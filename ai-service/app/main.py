"""FastAPI Biometric & Liveness Microservice (100% Open-Source Option A Stack).

Models & Engines:
  - Detection & 5-Point Alignment: OpenCV YuNet (MIT)
  - Separate Liveness / PAD Layer: MediaPipe Face Landmarker (Apache 2.0)
      + ONNX Runtime (MIT) [OpenVINO anti-spoof-mn3 (MIT) + MiniFASNet (Apache 2.0)]
      + OpenCV FFT/Specular Heuristic Fallback
  - Recognition: OpenCV SFace 128-D (Apache 2.0)
  - Vector Search: FAISS IndexFlatIP (MIT)
"""

from __future__ import annotations

import logging
import threading
import time
from contextlib import asynccontextmanager
from typing import Dict, List, Optional

import numpy as np
from fastapi import Depends, FastAPI, HTTPException, Response, status
from pydantic import BaseModel, Field

from app.core.config import Settings, get_settings
from app.core.security import verify_internal_hmac
from app.pipeline.detector import FaceDetector, decode_base64_image
from app.pipeline.liveness import LivenessPipeline
from app.pipeline.recognizer import (
    FaceRecognizer,
    cosine_similarity,
    decode_embedding_b64,
    encode_embedding_b64,
)
from app.pipeline.vector_store import FaissVectorStore

logger = logging.getLogger("cttc.ai")


class MetricsRegistry:
    """Thread-safe lightweight Prometheus metrics collector."""

    def __init__(self) -> None:
        self._lock = threading.Lock()
        self.requests_total: Dict[str, int] = {}
        self.liveness_outcomes: Dict[str, int] = {"passed": 0, "failed": 0}
        self.pad_modes: Dict[str, int] = {"onnx_ensemble": 0, "onnx_partial": 0, "heuristic_fallback": 0}
        self.inference_ms_sum: float = 0.0
        self.inference_ms_count: int = 0

    def record_request(self, endpoint: str) -> None:
        with self._lock:
            self.requests_total[endpoint] = self.requests_total.get(endpoint, 0) + 1

    def record_liveness(self, passed: bool, pad_mode: str, inference_ms: float) -> None:
        with self._lock:
            key = "passed" if passed else "failed"
            self.liveness_outcomes[key] = self.liveness_outcomes.get(key, 0) + 1
            self.pad_modes[pad_mode] = self.pad_modes.get(pad_mode, 0) + 1
            self.inference_ms_sum += inference_ms
            self.inference_ms_count += 1

    def render_prometheus(self, active_vectors: int) -> str:
        lines = [
            "# HELP cttc_ai_requests_total Total internal biometric API requests",
            "# TYPE cttc_ai_requests_total counter",
        ]
        with self._lock:
            for ep, val in sorted(self.requests_total.items()):
                lines.append(f'cttc_ai_requests_total{{endpoint="{ep}"}} {val}')

            lines.extend([
                "# HELP cttc_ai_liveness_outcomes_total Liveness gate pass/fail counts",
                "# TYPE cttc_ai_liveness_outcomes_total counter",
            ])
            for outcome, val in sorted(self.liveness_outcomes.items()):
                lines.append(f'cttc_ai_liveness_outcomes_total{{outcome="{outcome}"}} {val}')

            lines.extend([
                "# HELP cttc_ai_pad_mode_total PAD inference mode usage counts",
                "# TYPE cttc_ai_pad_mode_total counter",
            ])
            for mode, val in sorted(self.pad_modes.items()):
                lines.append(f'cttc_ai_pad_mode_total{{mode="{mode}"}} {val}')

            lines.extend([
                "# HELP cttc_ai_inference_duration_ms_sum Cumulative inference latency in ms",
                "# TYPE cttc_ai_inference_duration_ms_sum counter",
                f"cttc_ai_inference_duration_ms_sum {self.inference_ms_sum:.2f}",
                "# HELP cttc_ai_inference_duration_ms_count Total inference observations",
                "# TYPE cttc_ai_inference_duration_ms_count counter",
                f"cttc_ai_inference_duration_ms_count {self.inference_ms_count}",
                "# HELP cttc_ai_faiss_active_vectors Current vectors loaded in FAISS index",
                "# TYPE cttc_ai_faiss_active_vectors gauge",
                f"cttc_ai_faiss_active_vectors {active_vectors}",
            ])
        return "\n".join(lines) + "\n"


class PipelineContainer:
    """Holds initialized detector, liveness pipeline, recognizer, vector store, and metrics."""

    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self.detector = FaceDetector(settings)
        self.liveness = LivenessPipeline(settings, self.detector)
        self.recognizer = FaceRecognizer(settings)
        self.vector_store = FaissVectorStore(
            store_dir=settings.vector_store_path,
            dim=settings.embedding_dim,
            encryption_key_hex=settings.vector_encryption_key,
        )
        self.metrics = MetricsRegistry()


_container: Optional[PipelineContainer] = None
_container_lock = threading.Lock()


def get_pipeline(settings: Settings = Depends(get_settings)) -> PipelineContainer:
    """Dependency returning the initialized biometric pipeline container."""
    global _container
    with _container_lock:
        if _container is None:
            _container = PipelineContainer(settings)
        return _container


def set_pipeline_for_tests(container: Optional[PipelineContainer]) -> None:
    """Override or reset pipeline container in unit tests."""
    global _container
    with _container_lock:
        _container = container


@asynccontextmanager
async def lifespan(app: FastAPI):
    settings = get_settings()
    get_pipeline(settings)
    yield


app = FastAPI(
    title="CTTC Smart Attendance AI & Liveness Service",
    version="1.0.0",
    description="100% Open-Source Biometric Pipeline (YuNet + SFace 128-D + MediaPipe + MiniFASNet/anti-spoof-mn3 + FAISS)",
    lifespan=lifespan,
)


# --- Pydantic Request / Response Schemas ---


class EnrollRequest(BaseModel):
    student_id: int
    hostel_id: int = 1
    pose_type: str = "FRONTAL"
    image_b64: str
    check_duplicate: bool = True


class VerifyRequest(BaseModel):
    student_id: int
    challenge_type: str = "PASSIVE_BURST"
    frames_b64: List[str] = Field(min_length=1, max_length=12)
    min_liveness: Optional[float] = None
    min_similarity: Optional[float] = None
    enrolled_embeddings_b64: Optional[List[str]] = None


class IdentifyRequest(BaseModel):
    hostel_id: int
    challenge_type: str = "PASSIVE_BURST"
    frames_b64: List[str] = Field(min_length=1, max_length=12)
    min_liveness: Optional[float] = None
    min_similarity: Optional[float] = None
    min_margin: Optional[float] = None


class VectorPointInput(BaseModel):
    point_id: str
    pose_type: str = "CENTROID"
    is_centroid: Optional[bool] = None
    vector: List[float]


class VectorUpsertRequest(BaseModel):
    student_id: int
    hostel_id: int
    points: List[VectorPointInput] = Field(min_length=1)


# --- Endpoints ---


@app.get("/internal/v1/health")
async def health_check(pipeline: PipelineContainer = Depends(get_pipeline)):
    """Health and loaded-model status endpoint."""
    models_loaded: List[str] = []
    if pipeline.detector.model_loaded:
        models_loaded.append(pipeline.detector.backend)
    if pipeline.recognizer.model_loaded:
        models_loaded.append(pipeline.recognizer.backend)
    models_loaded.extend(pipeline.liveness.loaded_model_names)

    all_core_ready = pipeline.detector.model_loaded and pipeline.recognizer.model_loaded
    return {
        "status": "healthy" if all_core_ready else "degraded",
        "detector_backend": pipeline.detector.backend,
        "recognizer_backend": pipeline.recognizer.backend,
        "pad_mode": (
            "onnx_ensemble"
            if len([m for m in pipeline.liveness.loaded_model_names if m != "mediapipe_face_landmarker"]) >= 2
            else ("onnx_partial" if any(m in pipeline.liveness.loaded_model_names for m in ("anti_spoof_mn3", "minifasnet_v2", "minifasnet_v1se")) else "heuristic_fallback")
        ),
        "models_loaded": models_loaded,
        "faiss_connected": True,
        "active_vectors": pipeline.vector_store.count,
    }


@app.get("/metrics")
async def prometheus_metrics(pipeline: PipelineContainer = Depends(get_pipeline)):
    """Prometheus text exposition metrics endpoint."""
    body = pipeline.metrics.render_prometheus(pipeline.vector_store.count)
    return Response(content=body, media_type="text/plain; version=0.0.4")


@app.post(
    "/internal/v1/enroll/validate-and-extract",
    dependencies=[Depends(verify_internal_hmac)],
)
async def enroll_validate_and_extract(
    req: EnrollRequest,
    pipeline: PipelineContainer = Depends(get_pipeline),
):
    """Validate enrollment frame quality, run strict passive PAD, extract 128-D SFace, and check 1:N duplicates."""
    t0 = time.perf_counter()
    pipeline.metrics.record_request("enroll")

    try:
        frame_bgr = decode_base64_image(req.image_b64)
    except Exception as exc:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail={"error_code": "INVALID_IMAGE_DATA", "message": str(exc)},
        ) from exc

    faces = pipeline.detector.detect_faces(frame_bgr)
    quality, aligned = pipeline.detector.assess_quality(
        frame_bgr,
        faces,
        pose_type=req.pose_type,
        enforce_resolution=True,
    )
    if not quality.passed or aligned is None:
        reasons_str = ", ".join(quality.failure_reasons) if quality.failure_reasons else "Unknown"
        guidance_str = " ".join(quality.guidance) if quality.guidance else ""
        msg = f"Enrollment quality failed ({reasons_str}). {guidance_str}".strip()
        logger.warning("Quality gate failed for %s: %s", req.pose_type, msg)
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail={
                "error_code": "QUALITY_GATE_FAILED",
                "message": msg,
                "quality": quality.to_dict(),
            },
        )

    # Separate Enrollment Liveness Gate (strict threshold >= 0.90 by default)
    liveness_verdict = pipeline.liveness.evaluate(
        [frame_bgr],
        [faces],
        challenge_type="PASSIVE_BURST",
        min_liveness=pipeline.settings.min_enrollment_liveness_score,
    )
    if not liveness_verdict.liveness_passed:
        elapsed_ms = (time.perf_counter() - t0) * 1000.0
        pipeline.metrics.record_liveness(False, liveness_verdict.pad_mode, elapsed_ms)
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail={
                "error_code": "ENROLLMENT_LIVENESS_FAILED",
                "message": "Live camera capture required; presentation attack suspected.",
                "liveness_score": liveness_verdict.liveness_score,
                "pad_mode": liveness_verdict.pad_mode,
                "onnx_pad_active": liveness_verdict.onnx_pad_active,
                "suspected_attack_type": liveness_verdict.suspected_attack_type,
            },
        )

    try:
        embedding = pipeline.recognizer.extract_embedding(aligned)
    except RuntimeError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail={"error_code": "MODEL_NOT_READY", "message": str(exc)},
        ) from exc

    duplicate_candidates: List[dict] = []
    twin_required = False
    hard_duplicate = False

    if req.check_duplicate and pipeline.vector_store.count > 0:
        hits = pipeline.vector_store.search(
            embedding,
            top_k=5,
            hostel_id=None,
            exclude_student_id=req.student_id,
        )
        for hit in hits:
            if hit.similarity >= pipeline.settings.duplicate_soft_threshold:
                duplicate_candidates.append(
                    {
                        "student_id": hit.student_id,
                        "point_id": hit.point_id,
                        "similarity": round(hit.similarity, 4),
                    }
                )
            if hit.similarity >= pipeline.settings.duplicate_hard_threshold:
                hard_duplicate = True
            elif hit.similarity >= pipeline.settings.duplicate_soft_threshold:
                twin_required = True

    elapsed_ms = (time.perf_counter() - t0) * 1000.0
    pipeline.metrics.record_liveness(True, liveness_verdict.pad_mode, elapsed_ms)

    if hard_duplicate:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail={
                "error_code": "DUPLICATE_IDENTITY_DETECTED",
                "message": "Face matches another enrolled student above hard duplicate threshold.",
                "duplicate_candidates": duplicate_candidates,
            },
        )

    return {
        "passed": True,
        "quality": quality.to_dict(),
        "liveness_passed": True,
        "liveness_score": liveness_verdict.liveness_score,
        "pad_mode": liveness_verdict.pad_mode,
        "onnx_pad_active": liveness_verdict.onnx_pad_active,
        "passive_pad_score": liveness_verdict.passive_pad_score,
        "heuristic_score": liveness_verdict.heuristic_score,
        "embedding_b64": encode_embedding_b64(embedding),
        "embedding_vector": [round(float(x), 6) for x in embedding.tolist()],
        "embedding_dim": pipeline.settings.embedding_dim,
        "twin_disambiguation_required": twin_required,
        "duplicate_candidates": duplicate_candidates,
        "inference_ms": round(elapsed_ms, 2),
    }


@app.post(
    "/internal/v1/verify",
    dependencies=[Depends(verify_internal_hmac)],
)
async def verify_one_to_one(
    req: VerifyRequest,
    pipeline: PipelineContainer = Depends(get_pipeline),
):
    """1:1 Mobile Verification with strictly decoupled Liveness Gate before Identity Match."""
    t0 = time.perf_counter()
    pipeline.metrics.record_request("verify")

    frames_bgr, faces_per_frame = _decode_and_detect_burst(req.frames_b64, pipeline)
    min_liv = req.min_liveness if req.min_liveness is not None else pipeline.settings.min_liveness_score
    min_sim = req.min_similarity if req.min_similarity is not None else pipeline.settings.min_face_match_1to1

    # GATE A: Independent Liveness / PAD Gate
    liveness_verdict = pipeline.liveness.evaluate(
        frames_bgr,
        faces_per_frame,
        challenge_type=req.challenge_type,
        min_liveness=min_liv,
    )

    if not liveness_verdict.liveness_passed:
        elapsed_ms = (time.perf_counter() - t0) * 1000.0
        pipeline.metrics.record_liveness(False, liveness_verdict.pad_mode, elapsed_ms)
        # Never run or pass identity matching when liveness fails
        return {
            "liveness_passed": False,
            "liveness_score": liveness_verdict.liveness_score,
            "attack_type": liveness_verdict.suspected_attack_type,
            "pad_mode": liveness_verdict.pad_mode,
            "onnx_pad_active": liveness_verdict.onnx_pad_active,
            "passive_pad_score": liveness_verdict.passive_pad_score,
            "heuristic_score": liveness_verdict.heuristic_score,
            "active_challenge_passed": liveness_verdict.active_challenge_passed,
            "dhash_consistent": liveness_verdict.dhash_consistent,
            "models_used": liveness_verdict.models_used,
            "face_matched": False,
            "similarity": 0.0,
            "matched_point_id": None,
            "frames_analyzed": len(frames_bgr),
            "inference_ms": round(elapsed_ms, 2),
        }

    # GATE B: Identity Matching (128-D SFace) — runs ONLY after liveness passes
    aligned = _select_best_aligned_face(frames_bgr, faces_per_frame, pipeline)
    try:
        probe_vec = pipeline.recognizer.extract_embedding(aligned)
    except RuntimeError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail={"error_code": "MODEL_NOT_READY", "message": str(exc)},
        ) from exc

    best_sim = -1.0
    matched_point_id: Optional[str] = None

    if req.enrolled_embeddings_b64:
        for idx, b64_vec in enumerate(req.enrolled_embeddings_b64):
            ref_vec = decode_embedding_b64(b64_vec, expected_dim=pipeline.settings.embedding_dim)
            sim = cosine_similarity(probe_vec, ref_vec)
            if sim > best_sim:
                best_sim = sim
                matched_point_id = f"inline_{idx}"
    else:
        hits = pipeline.vector_store.search(probe_vec, top_k=5)
        student_hits = [h for h in hits if h.student_id == req.student_id]
        if not student_hits:
            # Direct comparison against all stored student vectors if outside top-k
            student_vecs = pipeline.vector_store.get_student_vectors(req.student_id)
            for idx, ref_vec in enumerate(student_vecs):
                sim = cosine_similarity(probe_vec, ref_vec)
                if sim > best_sim:
                    best_sim = sim
                    matched_point_id = f"student_{req.student_id}_{idx}"
        else:
            best_sim = student_hits[0].similarity
            matched_point_id = student_hits[0].point_id

    best_sim = max(0.0, best_sim) if best_sim >= 0 else 0.0
    face_matched = best_sim >= min_sim

    elapsed_ms = (time.perf_counter() - t0) * 1000.0
    pipeline.metrics.record_liveness(True, liveness_verdict.pad_mode, elapsed_ms)

    return {
        "liveness_passed": True,
        "liveness_score": liveness_verdict.liveness_score,
        "attack_type": "NONE",
        "pad_mode": liveness_verdict.pad_mode,
        "onnx_pad_active": liveness_verdict.onnx_pad_active,
        "passive_pad_score": liveness_verdict.passive_pad_score,
        "heuristic_score": liveness_verdict.heuristic_score,
        "active_challenge_passed": liveness_verdict.active_challenge_passed,
        "dhash_consistent": liveness_verdict.dhash_consistent,
        "models_used": liveness_verdict.models_used,
        "face_matched": bool(face_matched),
        "similarity": round(float(best_sim), 4),
        "matched_point_id": matched_point_id if face_matched else None,
        "frames_analyzed": len(frames_bgr),
        "inference_ms": round(elapsed_ms, 2),
    }


@app.post(
    "/internal/v1/identify",
    dependencies=[Depends(verify_internal_hmac)],
)
async def identify_one_to_many(
    req: IdentifyRequest,
    pipeline: PipelineContainer = Depends(get_pipeline),
):
    """1:N Desk Identification scoped by hostel_id with twin-collision guard."""
    t0 = time.perf_counter()
    pipeline.metrics.record_request("identify")

    frames_bgr, faces_per_frame = _decode_and_detect_burst(req.frames_b64, pipeline)
    min_liv = req.min_liveness if req.min_liveness is not None else pipeline.settings.min_liveness_score
    min_sim = req.min_similarity if req.min_similarity is not None else pipeline.settings.min_face_match_1ton
    min_margin = req.min_margin if req.min_margin is not None else pipeline.settings.twin_margin_min

    # GATE A: Independent Liveness / PAD Gate
    liveness_verdict = pipeline.liveness.evaluate(
        frames_bgr,
        faces_per_frame,
        challenge_type=req.challenge_type,
        min_liveness=min_liv,
    )
    if not liveness_verdict.liveness_passed:
        elapsed_ms = (time.perf_counter() - t0) * 1000.0
        pipeline.metrics.record_liveness(False, liveness_verdict.pad_mode, elapsed_ms)
        return {
            "liveness_passed": False,
            "liveness_score": liveness_verdict.liveness_score,
            "attack_type": liveness_verdict.suspected_attack_type,
            "pad_mode": liveness_verdict.pad_mode,
            "onnx_pad_active": liveness_verdict.onnx_pad_active,
            "identified": False,
            "student_id": None,
            "similarity": 0.0,
            "margin_over_second": 0.0,
            "twin_collision": False,
            "inference_ms": round(elapsed_ms, 2),
        }

    # GATE B: 1:N FAISS Cosine Search
    aligned = _select_best_aligned_face(frames_bgr, faces_per_frame, pipeline)
    try:
        probe_vec = pipeline.recognizer.extract_embedding(aligned)
    except RuntimeError as exc:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail={"error_code": "MODEL_NOT_READY", "message": str(exc)},
        ) from exc

    hits = pipeline.vector_store.search(probe_vec, top_k=15, hostel_id=req.hostel_id)
    if not hits:
        # Campus-wide fallback if no vectors in home hostel
        hits = pipeline.vector_store.search(probe_vec, top_k=15, hostel_id=None)

    # Deduplicate to best score per distinct student_id
    per_student_best: Dict[int, float] = {}
    for h in hits:
        prev = per_student_best.get(h.student_id, -1.0)
        if h.similarity > prev:
            per_student_best[h.student_id] = h.similarity

    ranked = sorted(per_student_best.items(), key=lambda kv: kv[1], reverse=True)
    top1_id = ranked[0][0] if ranked else None
    top1_sim = max(0.0, ranked[0][1]) if ranked else 0.0
    top2_sim = max(0.0, ranked[1][1]) if len(ranked) >= 2 else 0.0
    margin = (top1_sim - top2_sim) if len(ranked) >= 2 else top1_sim

    meets_threshold = top1_id is not None and top1_sim >= min_sim
    twin_collision = bool(meets_threshold and len(ranked) >= 2 and margin < min_margin)
    identified = bool(meets_threshold and not twin_collision)

    elapsed_ms = (time.perf_counter() - t0) * 1000.0
    pipeline.metrics.record_liveness(True, liveness_verdict.pad_mode, elapsed_ms)

    return {
        "liveness_passed": True,
        "liveness_score": liveness_verdict.liveness_score,
        "attack_type": "NONE",
        "pad_mode": liveness_verdict.pad_mode,
        "onnx_pad_active": liveness_verdict.onnx_pad_active,
        "identified": identified,
        "student_id": top1_id if meets_threshold else None,
        "similarity": round(float(top1_sim), 4),
        "margin_over_second": round(float(margin), 4),
        "twin_collision": twin_collision,
        "inference_ms": round(elapsed_ms, 2),
    }


@app.post(
    "/internal/v1/vectors/upsert",
    dependencies=[Depends(verify_internal_hmac)],
)
async def upsert_vectors(
    req: VectorUpsertRequest,
    pipeline: PipelineContainer = Depends(get_pipeline),
):
    """Upsert 128-D SFace embeddings into the FAISS vector store."""
    pipeline.metrics.record_request("vectors_upsert")
    try:
        upserted = pipeline.vector_store.upsert(
            student_id=req.student_id,
            hostel_id=req.hostel_id,
            points=[p.model_dump() for p in req.points],
        )
    except ValueError as exc:
        raise HTTPException(
            status_code=status.HTTP_400_BAD_REQUEST,
            detail={"error_code": "INVALID_VECTOR_DIM", "message": str(exc)},
        ) from exc

    return {"upserted": upserted, "active_vectors": pipeline.vector_store.count}


@app.delete(
    "/internal/v1/vectors/student/{student_id}",
    dependencies=[Depends(verify_internal_hmac)],
)
async def delete_student_vectors(
    student_id: int,
    pipeline: PipelineContainer = Depends(get_pipeline),
):
    """Purge all embeddings for student_id (DPDP erasure / re-enrollment)."""
    pipeline.metrics.record_request("vectors_delete")
    deleted = pipeline.vector_store.delete_student(student_id)
    if deleted == 0:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail={"error_code": "NOT_FOUND", "message": f"No vectors found for student_id={student_id}."},
        )
    return {"deleted_points": deleted, "active_vectors": pipeline.vector_store.count}


# --- Internal Helpers ---


def _decode_and_detect_burst(frames_b64: List[str], pipeline: PipelineContainer):
    frames_bgr: List[np.ndarray] = []
    faces_per_frame = []
    for raw_b64 in frames_b64:
        try:
            img = decode_base64_image(raw_b64)
        except Exception as exc:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail={"error_code": "INVALID_IMAGE_DATA", "message": str(exc)},
            ) from exc
        frames_bgr.append(img)
        faces = pipeline.detector.detect_faces(img)
        if len(faces) > 1:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail={
                    "error_code": "MULTIPLE_FACES_DETECTED",
                    "message": "Multiple faces detected in camera frame.",
                },
            )
        faces_per_frame.append(faces)

    if not any(len(f) == 1 for f in faces_per_frame):
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail={"error_code": "NO_FACE_DETECTED", "message": "No face detected in submitted frames."},
        )
    return frames_bgr, faces_per_frame


def _select_best_aligned_face(frames_bgr, faces_per_frame, pipeline: PipelineContainer) -> np.ndarray:
    best_idx = 0
    best_score = -1.0
    for idx, (frame, faces) in enumerate(zip(frames_bgr, faces_per_frame)):
        if not faces:
            continue
        yaw, pitch, roll = pipeline.detector.estimate_pose_euler(faces[0].landmarks, frame.shape)
        frontal_score = faces[0].confidence - 0.01 * (abs(yaw) + abs(pitch) + abs(roll))
        if frontal_score > best_score:
            best_score = frontal_score
            best_idx = idx
    return pipeline.detector.align_face(frames_bgr[best_idx], faces_per_frame[best_idx][0], output_size=112)
