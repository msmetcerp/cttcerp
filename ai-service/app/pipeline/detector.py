"""Face detection, 5-point affine alignment, pose estimation, and quality gates.

Uses OpenCV YuNet (cv2.FaceDetectorYN, MIT License) when weights are present,
with a clean OpenCV Haar-cascade fallback if weights have not yet been downloaded.
"""

from __future__ import annotations

import base64
import math
from dataclasses import dataclass, field
from pathlib import Path
from typing import Dict, List, Optional, Tuple

import cv2
import numpy as np

from app.core.config import Settings

# Standard 112x112 5-point reference landmarks used by OpenCV SFace / ArcFace alignment
ARCFACE_DST_LANDMARKS = np.array(
    [
        [38.2946, 51.6963],  # right eye (viewer's left)
        [73.5318, 51.5014],  # left eye (viewer's right)
        [56.0252, 71.7366],  # nose tip
        [41.5493, 92.3655],  # right mouth corner
        [70.7299, 92.2041],  # left mouth corner
    ],
    dtype=np.float32,
)

# Canonical 3D face model points matching the 5 YuNet keypoints for solvePnP
MODEL_3D_5PTS = np.array(
    [
        [-30.0, -30.0, -30.0],  # right eye
        [30.0, -30.0, -30.0],   # left eye
        [0.0, 0.0, 0.0],        # nose tip
        [-25.0, 30.0, -20.0],   # right mouth corner
        [25.0, 30.0, -20.0],    # left mouth corner
    ],
    dtype=np.float64,
)

POSE_BANDS: Dict[str, Tuple[Tuple[float, float], Tuple[float, float], float]] = {
    # pose_type: ((yaw_min, yaw_max), (pitch_min, pitch_max), max_abs_roll)
    "FRONTAL": ((-25.0, 25.0), (-25.0, 25.0), 25.0),
    "LEFT_15": ((-45.0, 45.0), (-25.0, 25.0), 25.0),
    "RIGHT_15": ((-45.0, 45.0), (-25.0, 25.0), 25.0),
    "PITCH_10": ((-30.0, 30.0), (-35.0, 35.0), 25.0),
    "VARIANT_GLASSES": ((-35.0, 35.0), (-35.0, 35.0), 25.0),
}


@dataclass
class DetectedFace:
    """Single detected face bounding box, 5 keypoints, and confidence."""

    bbox: Tuple[int, int, int, int]  # (x, y, w, h)
    confidence: float
    landmarks: np.ndarray  # shape (5, 2) float32


@dataclass
class QualityAssessment:
    """Deterministic quality assessment for enrollment and verification."""

    passed: bool
    face_count: int
    bbox_width: int
    bbox_height: int
    inter_ocular_px: float
    laplacian_var: float
    illumination_mean: float
    clipped_ratio: float
    lr_shadow_ratio: float
    yaw_deg: float
    pitch_deg: float
    roll_deg: float
    quality_score: float
    failure_reasons: List[str] = field(default_factory=list)
    guidance: List[str] = field(default_factory=list)

    def to_dict(self) -> dict:
        return {
            "passed": self.passed,
            "face_count": self.face_count,
            "bbox": {"w": self.bbox_width, "h": self.bbox_height},
            "inter_ocular_px": round(self.inter_ocular_px, 2),
            "laplacian": round(self.laplacian_var, 2),
            "illumination": round(self.illumination_mean, 2),
            "clipped_ratio": round(self.clipped_ratio, 4),
            "lr_shadow_ratio": round(self.lr_shadow_ratio, 3),
            "yaw": round(self.yaw_deg, 2),
            "pitch": round(self.pitch_deg, 2),
            "roll": round(self.roll_deg, 2),
            "quality_score": round(self.quality_score, 4),
            "failure_reasons": self.failure_reasons,
            "guidance": self.guidance,
        }


def decode_base64_image(image_b64: str) -> np.ndarray:
    """Decode base64 (with optional data-URI prefix) into BGR uint8 ndarray."""
    payload = image_b64.strip()
    if "," in payload and payload.lower().startswith("data:image"):
        payload = payload.split(",", 1)[1]
    raw = base64.b64decode(payload, validate=True)
    arr = np.frombuffer(raw, dtype=np.uint8)
    img = cv2.imdecode(arr, cv2.IMREAD_COLOR)
    if img is None or img.size == 0:
        raise ValueError("Unable to decode image bytes into BGR frame.")
    return img


class FaceDetector:
    """OpenCV YuNet (MIT) detector with 5-point alignment and quality validation."""

    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self.model_path: Path = settings.yunet_model_path
        self.backend = "unavailable"
        self.model_loaded = False
        self._yunet = None
        self._haar = None
        self._init_detector()

    def _init_detector(self) -> None:
        haar_path = Path(cv2.data.haarcascades) / "haarcascade_frontalface_default.xml"
        if haar_path.exists():
            self._haar = cv2.CascadeClassifier(str(haar_path))

        if self.model_path.exists() and hasattr(cv2, "FaceDetectorYN"):
            self._yunet = cv2.FaceDetectorYN.create(
                model=str(self.model_path),
                config="",
                input_size=(320, 320),
                score_threshold=0.40,
                nms_threshold=0.3,
                top_k=5000,
            )
            self.backend = "yunet_2023mar"
            self.model_loaded = True
        elif self._haar is not None:
            self.backend = "opencv_haar_fallback"
            self.model_loaded = False

    def detect_faces(self, image_bgr: np.ndarray) -> List[DetectedFace]:
        """Detect all faces in BGR frame and return bounding boxes + 5-point landmarks."""
        h, w = image_bgr.shape[:2]
        results: List[DetectedFace] = []
        if self._yunet is not None:
            self._yunet.setInputSize((w, h))
            _, raw_faces = self._yunet.detect(image_bgr)
            if raw_faces is not None and len(raw_faces) > 0:
                for row in raw_faces:
                    bx, by, bw, bh = int(row[0]), int(row[1]), int(row[2]), int(row[3])
                    landmarks = np.array(
                        [
                            [row[4], row[5]],
                            [row[6], row[7]],
                            [row[8], row[9]],
                            [row[10], row[11]],
                            [row[12], row[13]],
                        ],
                        dtype=np.float32,
                    )
                    results.append(
                        DetectedFace(
                            bbox=(max(0, bx), max(0, by), max(1, bw), max(1, bh)),
                            confidence=float(row[14]),
                            landmarks=landmarks,
                        )
                    )
                results.sort(key=lambda f: f.bbox[2] * f.bbox[3], reverse=True)
                return results

        # Fallback to Haar Cascade if YuNet returned 0 faces
        if self._haar is not None:
            gray = cv2.cvtColor(image_bgr, cv2.COLOR_BGR2GRAY)
            rects = self._haar.detectMultiScale(gray, scaleFactor=1.1, minNeighbors=4, minSize=(40, 40))
            for (x, y, w_box, h_box) in rects:
                re_x, re_y = x + 0.3 * w_box, y + 0.35 * h_box
                le_x, le_y = x + 0.7 * w_box, y + 0.35 * h_box
                n_x, n_y = x + 0.5 * w_box, y + 0.55 * h_box
                rm_x, rm_y = x + 0.35 * w_box, y + 0.75 * h_box
                lm_x, lm_y = x + 0.65 * w_box, y + 0.75 * h_box
                landmarks = np.array(
                    [[re_x, re_y], [le_x, le_y], [n_x, n_y], [rm_x, rm_y], [lm_x, lm_y]],
                    dtype=np.float32,
                )
                results.append(
                    DetectedFace(
                        bbox=(x, y, w_box, h_box),
                        confidence=0.75,
                        landmarks=landmarks,
                    )
                )
            results.sort(key=lambda f: f.bbox[2] * f.bbox[3], reverse=True)
            return results

        return []

    @staticmethod
    def _approximate_landmarks(bx: int, by: int, bw: int, bh: int) -> np.ndarray:
        """Estimate canonical 5-point landmarks from bbox when Haar fallback is active."""
        return np.array(
            [
                [bx + 0.34 * bw, by + 0.38 * bh],
                [bx + 0.66 * bw, by + 0.38 * bh],
                [bx + 0.50 * bw, by + 0.56 * bh],
                [bx + 0.37 * bw, by + 0.76 * bh],
                [bx + 0.63 * bw, by + 0.76 * bh],
            ],
            dtype=np.float32,
        )

    @staticmethod
    def align_face(image_bgr: np.ndarray, face: DetectedFace, output_size: int = 112) -> np.ndarray:
        """Warp face crop into aligned 112x112 BGR image via similarity transform."""
        scale = output_size / 112.0
        dst = ARCFACE_DST_LANDMARKS * scale
        matrix, _ = cv2.estimateAffinePartial2D(face.landmarks, dst, method=cv2.LMEDS)
        if matrix is None:
            x, y, w, h = face.bbox
            crop = image_bgr[max(0, y) : max(1, y + h), max(0, x) : max(1, x + w)]
            return cv2.resize(crop, (output_size, output_size), interpolation=cv2.INTER_LINEAR)
        return cv2.warpAffine(
            image_bgr,
            matrix,
            (output_size, output_size),
            flags=cv2.INTER_LINEAR,
            borderMode=cv2.BORDER_REFLECT_101,
        )

    @staticmethod
    def estimate_pose_euler(
        landmarks: np.ndarray,
        image_shape: Tuple[int, int, int],
    ) -> Tuple[float, float, float]:
        """Estimate (yaw, pitch, roll) in degrees from 5 facial landmarks."""
        right_eye, left_eye, nose, right_mouth, left_mouth = landmarks

        # Roll from eye line angle
        dx = float(left_eye[0] - right_eye[0])
        dy = float(left_eye[1] - right_eye[1])
        roll_deg = math.degrees(math.atan2(dy, max(abs(dx), 1e-5)))

        h, w = image_shape[:2]
        focal = float(max(w, h))
        cam_matrix = np.array(
            [[focal, 0.0, w / 2.0], [0.0, focal, h / 2.0], [0.0, 0.0, 1.0]],
            dtype=np.float64,
        )
        dist_coeffs = np.zeros((4, 1), dtype=np.float64)
        ok, rvec, _ = cv2.solvePnP(
            MODEL_3D_5PTS,
            landmarks.astype(np.float64),
            cam_matrix,
            dist_coeffs,
            flags=cv2.SOLVEPNP_EPNP,
        )
        if ok:
            rmat, _ = cv2.Rodrigues(rvec)
            sy = math.sqrt(rmat[0, 0] ** 2 + rmat[1, 0] ** 2)
            if sy > 1e-6:
                pitch = math.degrees(math.atan2(rmat[2, 1], rmat[2, 2]))
                yaw = math.degrees(math.atan2(-rmat[2, 0], sy))
                # Normalize pitch around 0 for upright face
                if pitch > 90:
                    pitch -= 180
                elif pitch < -90:
                    pitch += 180
                return float(yaw), float(pitch), float(roll_deg)

        # Geometric fallback if solvePnP fails
        eye_mid_x = 0.5 * (right_eye[0] + left_eye[0])
        iod = max(float(np.linalg.norm(left_eye - right_eye)), 1e-5)
        yaw_fallback = ((float(nose[0]) - float(eye_mid_x)) / iod) * 45.0
        eye_mid_y = 0.5 * (right_eye[1] + left_eye[1])
        mouth_mid_y = 0.5 * (right_mouth[1] + left_mouth[1])
        face_v = max(float(mouth_mid_y - eye_mid_y), 1e-5)
        pitch_fallback = (((float(nose[1]) - float(eye_mid_y)) / face_v) - 0.5) * 40.0
        return float(yaw_fallback), float(pitch_fallback), float(roll_deg)

    def assess_quality(
        self,
        image_bgr: np.ndarray,
        faces: List[DetectedFace],
        pose_type: str = "FRONTAL",
        enforce_resolution: bool = True,
    ) -> Tuple[QualityAssessment, Optional[np.ndarray]]:
        """Validate single-face, resolution, blur, illumination, and pose gates."""
        failure_reasons: List[str] = []
        guidance: List[str] = []

        if len(faces) == 0:
            return (
                QualityAssessment(
                    passed=False,
                    face_count=0,
                    bbox_width=0,
                    bbox_height=0,
                    inter_ocular_px=0.0,
                    laplacian_var=0.0,
                    illumination_mean=0.0,
                    clipped_ratio=1.0,
                    lr_shadow_ratio=1.0,
                    yaw_deg=0.0,
                    pitch_deg=0.0,
                    roll_deg=0.0,
                    quality_score=0.0,
                    failure_reasons=["NO_FACE_DETECTED"],
                    guidance=["Position your face inside the camera oval."],
                ),
                None,
            )

        if len(faces) > 1:
            failure_reasons.append("MULTIPLE_FACES_DETECTED")
            guidance.append("Ensure nobody else is behind you in the camera frame.")

        primary = faces[0]
        x, y, bw, bh = primary.bbox
        iod = float(np.linalg.norm(primary.landmarks[1] - primary.landmarks[0]))
        aligned = self.align_face(image_bgr, primary, output_size=112)

        if enforce_resolution and (
            bw < self.settings.min_bbox_px
            or bh < self.settings.min_bbox_px
            or iod < self.settings.min_iod_px
        ):
            failure_reasons.append("LOW_FACE_RESOLUTION")
            guidance.append("Move closer to the camera for clearer facial detail.")

        # Sharpness via Variance of Laplacian on aligned 112x112 crop
        gray_aligned = cv2.cvtColor(aligned, cv2.COLOR_BGR2GRAY)
        lap_var = float(cv2.Laplacian(gray_aligned, cv2.CV_64F).var())
        if lap_var < self.settings.min_laplacian_var:
            failure_reasons.append("BLURRY_IMAGE")
            guidance.append("Hold still; image is too blurry.")

        # Illumination & exposure on face crop (HSV V-channel)
        hsv = cv2.cvtColor(aligned, cv2.COLOR_BGR2HSV)
        v_chan = hsv[:, :, 2].astype(np.float32)
        illum_mean = float(np.mean(v_chan))
        clipped = float(np.mean((v_chan <= 3.0) | (v_chan >= 253.0)))
        left_mean = max(float(np.mean(v_chan[:, :56])), 1.0)
        right_mean = max(float(np.mean(v_chan[:, 56:])), 1.0)
        lr_ratio = max(left_mean / right_mean, right_mean / left_mean)

        if illum_mean < self.settings.min_illumination or illum_mean > self.settings.max_illumination:
            failure_reasons.append("POOR_ILLUMINATION")
            guidance.append("Avoid bright backlight or dark shadows; face the desk light.")
        if clipped >= self.settings.max_clipped_ratio:
            failure_reasons.append("OVER_OR_UNDER_EXPOSED")
            guidance.append("Adjust lighting to avoid blown-out highlights or deep shadows.")
        if lr_ratio > self.settings.max_lr_shadow_ratio:
            failure_reasons.append("UNEVEN_LIGHTING")
            guidance.append("Center yourself under even lighting.")

        # Head pose validation
        yaw, pitch, roll = self.estimate_pose_euler(primary.landmarks, image_bgr.shape)
        band = POSE_BANDS.get(pose_type.upper(), POSE_BANDS["FRONTAL"])
        (yaw_min, yaw_max), (pitch_min, pitch_max), max_roll = band
        if not (yaw_min <= yaw <= yaw_max) or not (pitch_min <= pitch <= pitch_max) or abs(roll) > max_roll:
            failure_reasons.append("HEAD_POSE_OUT_OF_RANGE")
            guidance.append(f"Adjust head angle toward camera (current yaw: {yaw:.0f}°, pitch: {pitch:.0f}°).")

        # Composite quality score [0, 1]
        blur_score = min(1.0, lap_var / max(self.settings.min_laplacian_var * 2.0, 1.0))
        illum_score = max(0.0, 1.0 - abs(illum_mean - 135.0) / 135.0)
        pose_penalty = min(1.0, (abs(yaw) + abs(pitch) + abs(roll)) / 60.0)
        quality_score = max(0.0, min(1.0, 0.45 * blur_score + 0.35 * illum_score + 0.20 * (1.0 - pose_penalty)))

        passed = len(failure_reasons) == 0
        return (
            QualityAssessment(
                passed=passed,
                face_count=len(faces),
                bbox_width=bw,
                bbox_height=bh,
                inter_ocular_px=iod,
                laplacian_var=lap_var,
                illumination_mean=illum_mean,
                clipped_ratio=clipped,
                lr_shadow_ratio=lr_ratio,
                yaw_deg=yaw,
                pitch_deg=pitch,
                roll_deg=roll,
                quality_score=quality_score,
                failure_reasons=failure_reasons,
                guidance=guidance,
            ),
            aligned,
        )
