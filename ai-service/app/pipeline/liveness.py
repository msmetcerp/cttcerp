"""Separate Presentation Attack Detection (PAD / Liveness) Pipeline.

Combines three strictly decoupled layers:
  (a) MediaPipe Face Landmarker (Apache 2.0): active blink/head-pose challenge verification
      + burst frame-consistency dHash check (rejects static/identical frame replays).
  (b) ONNX Runtime (MIT) passive PAD ensemble:
      - OpenVINO anti-spoof-mn3 (MIT)
      - Silent-Face MiniFASNetV2 / MiniFASNetV1SE (Apache 2.0)
  (c) OpenCV FFT high-frequency moiré + specular highlight + chrominance heuristic fallback
      used ONLY when ONNX PAD weights have not yet been downloaded, and explicitly tagged
      in response metadata (`pad_mode: "heuristic_fallback"` vs `"onnx_ensemble"`).
"""

from __future__ import annotations

import logging
from dataclasses import dataclass, field
from pathlib import Path
from typing import Dict, List, Optional, Tuple

import cv2
import numpy as np

from app.core.config import Settings
from app.pipeline.detector import DetectedFace, FaceDetector

logger = logging.getLogger(__name__)

try:
    import onnxruntime as ort
except ImportError:  # pragma: no cover
    ort = None  # type: ignore

try:
    import mediapipe as mp
    from mediapipe.tasks import python as mp_python
    from mediapipe.tasks.python import vision as mp_vision
except ImportError:  # pragma: no cover
    mp = None  # type: ignore
    mp_python = None  # type: ignore
    mp_vision = None  # type: ignore


@dataclass
class LivenessVerdict:
    """Structured liveness verdict explicitly separating passive PAD vs heuristic mode."""

    liveness_passed: bool
    liveness_score: float
    pad_mode: str  # "onnx_ensemble" | "onnx_partial" | "heuristic_fallback"
    onnx_pad_active: bool
    passive_pad_score: Optional[float]
    heuristic_score: float
    active_challenge_passed: bool
    active_challenge_score: float
    dhash_consistent: bool
    suspected_attack_type: str  # NONE | PRINT_PHOTO | SCREEN_REPLAY | STATIC_FRAME_REPLAY | CHALLENGE_MISMATCH
    models_used: List[str] = field(default_factory=list)
    details: Dict[str, object] = field(default_factory=dict)


def compute_dhash(image_bgr: np.ndarray, hash_size: int = 8) -> int:
    """Compute 64-bit difference hash (dHash) for frame replay & cut detection."""
    gray = cv2.cvtColor(image_bgr, cv2.COLOR_BGR2GRAY)
    resized = cv2.resize(gray, (hash_size + 1, hash_size), interpolation=cv2.INTER_AREA)
    diff = resized[:, 1:] > resized[:, :-1]
    bits = 0
    for idx, val in enumerate(diff.flatten()):
        if val:
            bits |= 1 << idx
    return bits


def hamming_distance(a: int, b: int) -> int:
    """Hamming distance between two 64-bit dHash integers."""
    return (a ^ b).bit_count()


def _softmax(logits: np.ndarray) -> np.ndarray:
    shifted = logits - np.max(logits, axis=-1, keepdims=True)
    exp = np.exp(shifted)
    return exp / np.sum(exp, axis=-1, keepdims=True)


def _crop_with_scale(
    image_bgr: np.ndarray,
    bbox: Tuple[int, int, int, int],
    scale: float,
    out_w: int,
    out_h: int,
) -> np.ndarray:
    """Multi-scale MiniFASNet context crop preserving bezel/edge cues."""
    src_h, src_w = image_bgr.shape[:2]
    x, y, box_w, box_h = bbox
    scale = min(scale, (src_h - 1) / max(box_h, 1), (src_w - 1) / max(box_w, 1))
    scale = max(scale, 1.0)
    new_w = box_w * scale
    new_h = box_h * scale
    cx = x + box_w / 2.0
    cy = y + box_h / 2.0

    x1 = max(0, int(cx - new_w / 2.0))
    y1 = max(0, int(cy - new_h / 2.0))
    x2 = min(src_w, int(cx + new_w / 2.0))
    y2 = min(src_h, int(cy + new_h / 2.0))

    crop = image_bgr[y1:y2, x1:x2]
    if crop.size == 0:
        crop = image_bgr
    return cv2.resize(crop, (out_w, out_h), interpolation=cv2.INTER_LINEAR)


class LivenessPipeline:
    """Independent Presentation Attack Detection (PAD) & Active Challenge verifier."""

    def __init__(self, settings: Settings, detector: FaceDetector) -> None:
        self.settings = settings
        self.detector = detector

        self._mn3_session = self._load_onnx_session(settings.anti_spoof_mn3_path)
        self._minifas_v2_session = self._load_onnx_session(settings.minifasnet_v2_path)
        self._minifas_v1se_session = self._load_onnx_session(settings.minifasnet_v1se_path)
        self._landmarker = self._load_mediapipe_landmarker(settings.mediapipe_landmarker_path)

    @staticmethod
    def _load_onnx_session(model_path: Path):
        if ort is None or not model_path.exists():
            return None
        try:
            opts = ort.SessionOptions()
            opts.intra_op_num_threads = 2
            return ort.InferenceSession(str(model_path), sess_options=opts, providers=["CPUExecutionProvider"])
        except Exception as exc:  # pragma: no cover
            logger.warning("Failed to load ONNX PAD model %s: %s", model_path, exc)
            return None

    @staticmethod
    def _load_mediapipe_landmarker(task_path: Path):
        if mp_vision is None or mp_python is None or not task_path.exists():
            return None
        try:
            base_opts = mp_python.BaseOptions(model_asset_path=str(task_path))
            options = mp_vision.FaceLandmarkerOptions(
                base_options=base_opts,
                running_mode=mp_vision.RunningMode.IMAGE,
                num_faces=1,
                output_face_blendshapes=True,
                output_facial_transformation_matrixes=True,
            )
            return mp_vision.FaceLandmarker.create_from_options(options)
        except Exception as exc:  # pragma: no cover
            logger.warning("Failed to load MediaPipe Face Landmarker %s: %s", task_path, exc)
            return None

    @property
    def loaded_model_names(self) -> List[str]:
        names: List[str] = []
        if self._mn3_session is not None:
            names.append("anti_spoof_mn3")
        if self._minifas_v2_session is not None:
            names.append("minifasnet_v2")
        if self._minifas_v1se_session is not None:
            names.append("minifasnet_v1se")
        if self._landmarker is not None:
            names.append("mediapipe_face_landmarker")
        return names

    def evaluate(
        self,
        frames_bgr: List[np.ndarray],
        faces_per_frame: List[List[DetectedFace]],
        challenge_type: str = "PASSIVE_BURST",
        min_liveness: Optional[float] = None,
    ) -> LivenessVerdict:
        """Run multi-layer liveness verification across burst frames."""
        threshold = min_liveness if min_liveness is not None else self.settings.min_liveness_score

        if not frames_bgr:
            return LivenessVerdict(
                liveness_passed=False,
                liveness_score=0.0,
                pad_mode="heuristic_fallback",
                onnx_pad_active=False,
                passive_pad_score=None,
                heuristic_score=0.0,
                active_challenge_passed=False,
                active_challenge_score=0.0,
                dhash_consistent=False,
                suspected_attack_type="STATIC_FRAME_REPLAY",
                models_used=[],
                details={"error": "No frames provided"},
            )

        # 1. Frame-consistency dHash check (for multi-frame bursts)
        dhash_consistent, dhash_attack, dhash_distances = self._check_dhash_consistency(frames_bgr)

        # 2. Active challenge verification (MediaPipe blendshapes/pose or YuNet pose trajectory)
        active_passed, active_score, active_details = self._verify_active_challenge(
            frames_bgr, faces_per_frame, challenge_type
        )

        # 3. Passive PAD inference (ONNX ensemble if loaded) + OpenCV FFT/specular heuristic
        onnx_scores: List[float] = []
        onnx_models_used: List[str] = []
        heuristic_scores: List[float] = []
        fft_ratios: List[float] = []
        specular_ratios: List[float] = []

        for frame, faces in zip(frames_bgr, faces_per_frame):
            if not faces:
                continue
            bbox = faces[0].bbox
            m_scores, m_names = self._run_onnx_pad_frame(frame, bbox)
            onnx_scores.extend(m_scores)
            for name in m_names:
                if name not in onnx_models_used:
                    onnx_models_used.append(name)

            h_score, fft_r, spec_r = self._run_heuristic_pad_frame(frame, bbox)
            heuristic_scores.append(h_score)
            fft_ratios.append(fft_r)
            specular_ratios.append(spec_r)

        heuristic_avg = float(np.mean(heuristic_scores)) if heuristic_scores else 0.0
        passive_onnx_avg = float(np.mean(onnx_scores)) if onnx_scores else None

        if passive_onnx_avg is not None:
            onnx_pad_active = True
            if len(onnx_models_used) >= 2:
                pad_mode = "onnx_ensemble"
            else:
                pad_mode = "onnx_partial"
            # Combine passive ONNX PAD (75%) with signal heuristics (25%)
            pad_score = 0.75 * passive_onnx_avg + 0.25 * heuristic_avg
        else:
            onnx_pad_active = False
            pad_mode = "heuristic_fallback"
            pad_score = heuristic_avg

        # Final liveness score blends PAD + active challenge trajectory when active challenge requested
        if challenge_type.upper() == "PASSIVE_BURST":
            final_score = pad_score
        else:
            final_score = 0.70 * pad_score + 0.30 * active_score

        if not dhash_consistent:
            final_score = min(final_score, 0.25)

        suspected_attack = "NONE"
        if not dhash_consistent:
            suspected_attack = dhash_attack
        elif not active_passed:
            suspected_attack = "CHALLENGE_MISMATCH"
        elif final_score < threshold:
            avg_fft = float(np.mean(fft_ratios)) if fft_ratios else 0.0
            avg_spec = float(np.mean(specular_ratios)) if specular_ratios else 0.0
            if avg_fft > 0.38 or avg_spec > 0.14:
                suspected_attack = "SCREEN_REPLAY"
            else:
                suspected_attack = "PRINT_PHOTO"

        liveness_passed = (
            dhash_consistent
            and active_passed
            and final_score >= threshold
            and suspected_attack == "NONE"
        )

        models_used = list(onnx_models_used)
        if self._landmarker is not None:
            models_used.append("mediapipe_face_landmarker")
        if not onnx_pad_active:
            models_used.append("opencv_fft_specular_heuristic")

        return LivenessVerdict(
            liveness_passed=bool(liveness_passed),
            liveness_score=round(float(final_score), 4),
            pad_mode=pad_mode,
            onnx_pad_active=onnx_pad_active,
            passive_pad_score=round(passive_onnx_avg, 4) if passive_onnx_avg is not None else None,
            heuristic_score=round(heuristic_avg, 4),
            active_challenge_passed=bool(active_passed),
            active_challenge_score=round(float(active_score), 4),
            dhash_consistent=bool(dhash_consistent),
            suspected_attack_type=suspected_attack,
            models_used=models_used,
            details={
                "challenge_type": challenge_type,
                "frames_analyzed": len(frames_bgr),
                "dhash_distances": dhash_distances,
                "active_details": active_details,
                "avg_fft_high_freq_ratio": round(float(np.mean(fft_ratios)), 4) if fft_ratios else 0.0,
                "avg_specular_ratio": round(float(np.mean(specular_ratios)), 4) if specular_ratios else 0.0,
                "threshold": threshold,
            },
        )

    @staticmethod
    def _check_dhash_consistency(frames_bgr: List[np.ndarray]) -> Tuple[bool, str, List[int]]:
        """Detect identical bit-for-bit static frame replay or disjoint scene cuts."""
        if len(frames_bgr) <= 1:
            return True, "NONE", []
        hashes = [compute_dhash(f) for f in frames_bgr]
        distances = [hamming_distance(hashes[i], hashes[i + 1]) for i in range(len(hashes) - 1)]
        if all(d == 0 for d in distances):
            return False, "STATIC_FRAME_REPLAY", distances
        if any(d > 28 for d in distances):
            return False, "SCREEN_REPLAY", distances
        return True, "NONE", distances

    def _verify_active_challenge(
        self,
        frames_bgr: List[np.ndarray],
        faces_per_frame: List[List[DetectedFace]],
        challenge_type: str,
    ) -> Tuple[bool, float, Dict[str, object]]:
        """Verify MediaPipe blink / head-pose delta or fallback YuNet 5-point pose trajectory."""
        ct = challenge_type.upper()
        if ct == "PASSIVE_BURST":
            return True, 1.0, {"mode": "passive_only"}

        blink_scores: List[float] = []
        yaws: List[float] = []
        pitches: List[float] = []
        smile_scores: List[float] = []

        if self._landmarker is not None and mp is not None:
            for frame in frames_bgr:
                rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
                mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb)
                result = self._landmarker.detect(mp_image)
                if result.face_blendshapes:
                    b_map = {b.category_name: b.score for b in result.face_blendshapes[0]}
                    blink_scores.append(
                        max(b_map.get("eyeBlinkLeft", 0.0), b_map.get("eyeBlinkRight", 0.0))
                    )
                    smile_scores.append(
                        0.5 * (b_map.get("mouthSmileLeft", 0.0) + b_map.get("mouthSmileRight", 0.0))
                    )
                if result.facial_transformation_matrixes:
                    mat = result.facial_transformation_matrixes[0]
                    yaw_rad = np.arctan2(-mat[2, 0], np.sqrt(mat[0, 0] ** 2 + mat[1, 0] ** 2))
                    pitch_rad = np.arctan2(mat[2, 1], mat[2, 2])
                    yaws.append(float(np.degrees(yaw_rad)))
                    pitches.append(float(np.degrees(pitch_rad)))

        # Fallback pose trajectory from YuNet 5-point landmarks if MediaPipe task file not present
        if not yaws:
            for frame, faces in zip(frames_bgr, faces_per_frame):
                if faces:
                    yaw, pitch, _ = self.detector.estimate_pose_euler(faces[0].landmarks, frame.shape)
                    yaws.append(yaw)
                    pitches.append(pitch)

        yaw_span = (max(yaws) - min(yaws)) if len(yaws) >= 2 else 0.0
        pitch_span = (max(pitches) - min(pitches)) if len(pitches) >= 2 else 0.0
        max_blink = max(blink_scores) if blink_scores else 0.0
        max_smile = max(smile_scores) if smile_scores else 0.0

        details = {
            "yaw_span_deg": round(yaw_span, 2),
            "pitch_span_deg": round(pitch_span, 2),
            "max_blink_blendshape": round(max_blink, 3),
            "max_smile_blendshape": round(max_smile, 3),
            "mediapipe_active": self._landmarker is not None,
        }

        if "BLINK" in ct:
            if blink_scores:
                passed = max_blink >= 0.35
                score = min(1.0, max_blink / 0.55)
            else:
                # Without MediaPipe .task weights, require micro-pose motion in burst
                passed = yaw_span >= 2.0 or pitch_span >= 2.0
                score = min(1.0, max(yaw_span, pitch_span) / 8.0)
            if "TURN" in ct:
                turn_ok = yaw_span >= 8.0
                passed = passed and turn_ok
                score = 0.5 * score + 0.5 * min(1.0, yaw_span / 12.0)
            return passed, float(score), details

        if "TURN" in ct or "HEAD" in ct or "YAW" in ct:
            passed = yaw_span >= 8.0 or pitch_span >= 6.0
            score = min(1.0, max(yaw_span, pitch_span) / 12.0)
            return passed, float(score), details

        if "SMILE" in ct:
            if smile_scores:
                return max_smile >= 0.35, min(1.0, max_smile / 0.6), details
            return True, 0.85, details

        return True, 0.90, details

    def _run_onnx_pad_frame(
        self, frame_bgr: np.ndarray, bbox: Tuple[int, int, int, int]
    ) -> Tuple[List[float], List[str]]:
        """Run loaded ONNX passive PAD models (anti-spoof-mn3 & MiniFASNet)."""
        scores: List[float] = []
        names: List[str] = []

        if self._mn3_session is not None:
            crop = _crop_with_scale(frame_bgr, bbox, scale=1.5, out_w=128, out_h=128)
            rgb = cv2.cvtColor(crop, cv2.COLOR_BGR2RGB).astype(np.float32) / 255.0
            mean = np.array([0.5931, 0.4690, 0.4229], dtype=np.float32)
            std = np.array([0.2471, 0.2214, 0.2157], dtype=np.float32)
            tensor = np.transpose((rgb - mean) / std, (2, 0, 1))[None, ...]
            inp_name = self._mn3_session.get_inputs()[0].name
            out = self._mn3_session.run(None, {inp_name: tensor})[0]
            probs = _softmax(np.asarray(out, dtype=np.float32))
            # OpenVINO anti-spoof-mn3 index 0 = live/real, index 1 = spoof
            scores.append(float(probs[0, 0]))
            names.append("anti_spoof_mn3")

        if self._minifas_v2_session is not None:
            crop = _crop_with_scale(frame_bgr, bbox, scale=2.7, out_w=80, out_h=80)
            tensor = np.transpose(crop.astype(np.float32), (2, 0, 1))[None, ...]
            inp_name = self._minifas_v2_session.get_inputs()[0].name
            out = self._minifas_v2_session.run(None, {inp_name: tensor})[0]
            probs = _softmax(np.asarray(out, dtype=np.float32))
            # Silent-Face 3-class: [0=fake/bg, 1=real, 2=fake] or 2-class [0=spoof, 1=real]
            real_prob = float(probs[0, 1]) if probs.shape[-1] >= 2 else float(probs[0, 0])
            scores.append(real_prob)
            names.append("minifasnet_v2")

        if self._minifas_v1se_session is not None:
            crop = _crop_with_scale(frame_bgr, bbox, scale=4.0, out_w=80, out_h=80)
            tensor = np.transpose(crop.astype(np.float32), (2, 0, 1))[None, ...]
            inp_name = self._minifas_v1se_session.get_inputs()[0].name
            out = self._minifas_v1se_session.run(None, {inp_name: tensor})[0]
            probs = _softmax(np.asarray(out, dtype=np.float32))
            real_prob = float(probs[0, 1]) if probs.shape[-1] >= 2 else float(probs[0, 0])
            scores.append(real_prob)
            names.append("minifasnet_v1se")

        return scores, names

    @staticmethod
    def _run_heuristic_pad_frame(
        frame_bgr: np.ndarray,
        bbox: Tuple[int, int, int, int],
    ) -> Tuple[float, float, float]:
        """OpenCV FFT high-frequency moiré + specular highlight + chroma heuristic.

        Used as an auxiliary signal alongside ONNX PAD or as explicit fallback when
        ONNX PAD weights are not yet downloaded.
        """
        crop = _crop_with_scale(frame_bgr, bbox, scale=1.4, out_w=128, out_h=128)
        gray = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY).astype(np.float32)

        # 1. 2D FFT high-frequency moiré ratio (screen pixel grids spike outer frequency bands)
        f = np.fft.fft2(gray)
        fshift = np.fft.fftshift(f)
        mag = np.abs(fshift)
        cy, cx = 64, 64
        yy, xx = np.ogrid[:128, :128]
        dist = np.sqrt((yy - cy) ** 2 + (xx - cx) ** 2)
        total_energy = float(np.sum(mag[dist > 2.0])) + 1e-6
        high_freq_energy = float(np.sum(mag[dist > 34.0]))
        fft_high_ratio = high_freq_energy / total_energy

        # 2. Specular glare / blown highlight concentration (HSV S low + V very high)
        hsv = cv2.cvtColor(crop, cv2.COLOR_BGR2HSV)
        specular_mask = (hsv[:, :, 2] >= 242) & (hsv[:, :, 1] <= 38)
        specular_ratio = float(np.mean(specular_mask))

        # 3. Micro-texture Laplacian sharpness vs flat paper print
        lap_std = float(np.std(cv2.Laplacian(gray, cv2.CV_32F)))
        texture_ok = min(1.0, lap_std / 12.0)

        # Penalize excessive moiré (>0.34) or glare (>0.12)
        moire_penalty = max(0.0, (fft_high_ratio - 0.32) * 2.5)
        glare_penalty = max(0.0, (specular_ratio - 0.10) * 3.0)
        score = max(0.0, min(1.0, 0.55 + 0.45 * texture_ok - moire_penalty - glare_penalty))
        return float(score), float(fft_high_ratio), float(specular_ratio)
