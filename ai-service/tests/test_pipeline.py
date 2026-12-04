"""Unit tests for HMAC auth, replay defense, separate liveness gate, and FAISS search."""

from __future__ import annotations

import base64
import json
import time
import uuid
from pathlib import Path
from typing import List

import cv2
import numpy as np
import pytest
from fastapi.testclient import TestClient

from app.core.config import Settings, get_settings
from app.core.security import compute_service_signature, reset_nonce_guard_for_tests
from app.main import PipelineContainer, app, get_pipeline, set_pipeline_for_tests
from app.pipeline.detector import DetectedFace, QualityAssessment
from app.pipeline.liveness import LivenessVerdict
from app.pipeline.recognizer import l2_normalize
from app.pipeline.vector_store import FaissVectorStore


def _make_dummy_png_b64(seed: int = 1) -> str:
    rng = np.random.default_rng(seed)
    img = rng.integers(80, 180, size=(240, 240, 3), dtype=np.uint8)
    ok, buf = cv2.imencode(".png", img)
    assert ok
    return base64.b64encode(buf.tobytes()).decode("ascii")


def _signed_headers(secret: str, method: str, path: str, body: bytes, ts_offset: float = 0.0, nonce: str | None = None) -> dict:
    ts = str(int(time.time() + ts_offset))
    req_nonce = nonce or uuid.uuid4().hex
    sig = compute_service_signature(secret, method, path, ts, req_nonce, body)
    return {
        "X-Service-Timestamp": ts,
        "X-Service-Nonce": req_nonce,
        "X-Service-Signature": sig,
        "Content-Type": "application/json",
    }


class StubDetector:
    backend = "stub_yunet"
    model_loaded = True

    def detect_faces(self, image_bgr: np.ndarray) -> List[DetectedFace]:
        lm = np.array(
            [[80, 90], [150, 90], [115, 125], [90, 160], [140, 160]],
            dtype=np.float32,
        )
        return [DetectedFace(bbox=(40, 40, 170, 170), confidence=0.98, landmarks=lm)]

    @staticmethod
    def align_face(image_bgr: np.ndarray, face: DetectedFace, output_size: int = 112) -> np.ndarray:
        return cv2.resize(image_bgr, (output_size, output_size))

    @staticmethod
    def estimate_pose_euler(landmarks, image_shape):
        return 0.5, -0.5, 0.2

    @staticmethod
    def assess_quality(image_bgr, faces, pose_type="FRONTAL", enforce_resolution=True):
        return (
            QualityAssessment(
                passed=True,
                face_count=1,
                bbox_width=170,
                bbox_height=170,
                inter_ocular_px=70.0,
                laplacian_var=190.0,
                illumination_mean=130.0,
                clipped_ratio=0.0,
                lr_shadow_ratio=1.05,
                yaw_deg=0.5,
                pitch_deg=-0.5,
                roll_deg=0.2,
                quality_score=0.95,
            ),
            cv2.resize(image_bgr, (112, 112)),
        )


class StubRecognizer:
    backend = "stub_sface_128d"
    model_loaded = True

    def __init__(self, fixed_vec: np.ndarray) -> None:
        self._vec = l2_normalize(fixed_vec)

    def extract_embedding(self, aligned_112_bgr: np.ndarray) -> np.ndarray:
        return self._vec.copy()


class StubLiveness:
    loaded_model_names = ["anti_spoof_mn3", "minifasnet_v2"]

    def __init__(self, passed: bool, score: float, pad_mode: str = "onnx_ensemble") -> None:
        self.passed = passed
        self.score = score
        self.pad_mode = pad_mode

    def evaluate(self, frames_bgr, faces_per_frame, challenge_type="PASSIVE_BURST", min_liveness=None):
        return LivenessVerdict(
            liveness_passed=self.passed,
            liveness_score=self.score,
            pad_mode=self.pad_mode,
            onnx_pad_active=(self.pad_mode != "heuristic_fallback"),
            passive_pad_score=self.score if self.pad_mode != "heuristic_fallback" else None,
            heuristic_score=0.88,
            active_challenge_passed=self.passed,
            active_challenge_score=0.95 if self.passed else 0.15,
            dhash_consistent=True,
            suspected_attack_type="NONE" if self.passed else "SCREEN_REPLAY",
            models_used=["anti_spoof_mn3", "minifasnet_v2"] if self.pad_mode != "heuristic_fallback" else ["opencv_fft_specular_heuristic"],
        )


@pytest.fixture()
def test_env(tmp_path: Path):
    secret = "test-hmac-secret-32-chars-minimum"
    settings = Settings(
        ai_hmac_secret=secret,
        hmac_timestamp_window_seconds=5,
        require_hmac_auth=True,
        models_dir=str(tmp_path / "models"),
        vector_store_dir=str(tmp_path / "faiss"),
    )
    reset_nonce_guard_for_tests()
    app.dependency_overrides[get_settings] = lambda: settings

    container = PipelineContainer(settings)
    container.detector = StubDetector()  # type: ignore[assignment]
    probe_vec = l2_normalize(np.ones(128, dtype=np.float32))
    container.recognizer = StubRecognizer(probe_vec)  # type: ignore[assignment]
    container.liveness = StubLiveness(passed=True, score=0.96)  # type: ignore[assignment]
    set_pipeline_for_tests(container)
    app.dependency_overrides[get_pipeline] = lambda: container

    yield TestClient(app), settings, container, probe_vec

    app.dependency_overrides.clear()
    set_pipeline_for_tests(None)


def test_hmac_auth_rejects_missing_bad_sig_expired_and_replay(test_env):
    client, settings, _, _ = test_env
    path = "/internal/v1/vectors/upsert"
    payload = json.dumps({"student_id": 105, "hostel_id": 1, "points": [{"point_id": "p1", "vector": [0.1] * 128}]}).encode("utf-8")

    # 1. Missing headers -> 401
    r_missing = client.post(path, content=payload)
    assert r_missing.status_code == 401
    assert r_missing.json()["detail"]["error_code"] == "MISSING_SERVICE_AUTH_HEADERS"

    # 2. Expired timestamp (>5s window) -> 401
    expired_headers = _signed_headers(settings.ai_hmac_secret, "POST", path, payload, ts_offset=-12.0)
    r_expired = client.post(path, content=payload, headers=expired_headers)
    assert r_expired.status_code == 401
    assert r_expired.json()["detail"]["error_code"] == "TIMESTAMP_WINDOW_EXCEEDED"

    # 3. Invalid signature -> 401
    bad_headers = _signed_headers("wrong-secret", "POST", path, payload)
    r_bad = client.post(path, content=payload, headers=bad_headers)
    assert r_bad.status_code == 401
    assert r_bad.json()["detail"]["error_code"] == "INVALID_HMAC_SIGNATURE"

    # 4. Valid signature succeeds -> 200
    fixed_nonce = uuid.uuid4().hex
    valid_headers = _signed_headers(settings.ai_hmac_secret, "POST", path, payload, nonce=fixed_nonce)
    r_ok = client.post(path, content=payload, headers=valid_headers)
    assert r_ok.status_code == 200
    assert r_ok.json()["upserted"] == 1

    # 5. Replaying same nonce -> 401 NONCE_REPLAYED
    replay_headers = _signed_headers(settings.ai_hmac_secret, "POST", path, payload, nonce=fixed_nonce)
    r_replay = client.post(path, content=payload, headers=replay_headers)
    assert r_replay.status_code == 401
    assert r_replay.json()["detail"]["error_code"] == "NONCE_REPLAYED"


def test_separate_liveness_gate_blocks_even_exact_face_match(test_env):
    client, settings, container, probe_vec = test_env

    # Enroll exact matching vector for student 105
    container.vector_store.upsert(
        student_id=105,
        hostel_id=1,
        points=[{"point_id": "pt-105", "pose_type": "CENTROID", "vector": probe_vec.tolist()}],
    )

    # Simulate spoofed presentation attack (e.g., screen photo with identical face geometry)
    container.liveness = StubLiveness(passed=False, score=0.22, pad_mode="onnx_ensemble")  # type: ignore[assignment]

    path = "/internal/v1/verify"
    body = json.dumps(
        {
            "student_id": 105,
            "challenge_type": "PASSIVE_BURST",
            "frames_b64": [_make_dummy_png_b64(1), _make_dummy_png_b64(2), _make_dummy_png_b64(3)],
        }
    ).encode("utf-8")
    resp = client.post(path, content=body, headers=_signed_headers(settings.ai_hmac_secret, "POST", path, body))
    assert resp.status_code == 200
    data = resp.json()
    assert data["liveness_passed"] is False
    assert data["face_matched"] is False
    assert data["similarity"] == 0.0
    assert data["attack_type"] == "SCREEN_REPLAY"
    assert data["pad_mode"] == "onnx_ensemble"
    assert data["onnx_pad_active"] is True


def test_verify_separates_heuristic_fallback_metadata(test_env):
    client, settings, container, probe_vec = test_env
    container.vector_store.upsert(
        student_id=105,
        hostel_id=1,
        points=[{"point_id": "pt-105", "pose_type": "CENTROID", "vector": probe_vec.tolist()}],
    )
    container.liveness = StubLiveness(passed=True, score=0.91, pad_mode="heuristic_fallback")  # type: ignore[assignment]

    path = "/internal/v1/verify"
    body = json.dumps(
        {
            "student_id": 105,
            "challenge_type": "PASSIVE_BURST",
            "frames_b64": [_make_dummy_png_b64(4), _make_dummy_png_b64(5)],
        }
    ).encode("utf-8")
    resp = client.post(path, content=body, headers=_signed_headers(settings.ai_hmac_secret, "POST", path, body))
    assert resp.status_code == 200
    data = resp.json()
    assert data["liveness_passed"] is True
    assert data["face_matched"] is True
    assert data["similarity"] >= 0.99
    assert data["pad_mode"] == "heuristic_fallback"
    assert data["onnx_pad_active"] is False


def test_faiss_hostel_filtering_persistence_and_delete(tmp_path: Path):
    store = FaissVectorStore(store_dir=tmp_path / "vec", dim=128, encryption_key_hex="00" * 32)
    v1 = l2_normalize(np.eye(1, 128, 0, dtype=np.float32).reshape(-1))
    v2 = l2_normalize(np.eye(1, 128, 1, dtype=np.float32).reshape(-1))

    store.upsert(101, hostel_id=1, points=[{"point_id": "u1", "pose_type": "CENTROID", "vector": v1.tolist()}])
    store.upsert(202, hostel_id=2, points=[{"point_id": "u2", "pose_type": "CENTROID", "vector": v2.tolist()}])
    assert store.count == 2

    # Filtered search for hostel 1 returns only student 101
    hits_h1 = store.search(v1, top_k=5, hostel_id=1)
    assert len(hits_h1) == 1
    assert hits_h1[0].student_id == 101
    assert hits_h1[0].similarity > 0.99

    # Reload from encrypted disk persistence
    reloaded = FaissVectorStore(store_dir=tmp_path / "vec", dim=128, encryption_key_hex="00" * 32)
    assert reloaded.count == 2

    deleted = reloaded.delete_student(101)
    assert deleted == 1
    assert reloaded.count == 1
    assert reloaded.get_student_vectors(101) == []
