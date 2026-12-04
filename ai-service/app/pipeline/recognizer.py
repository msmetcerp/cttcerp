"""OpenCV SFace (FaceRecognizerSF, Apache 2.0) 128-D embedding extraction & scoring."""

from __future__ import annotations

import base64
import logging
from pathlib import Path
from typing import Optional

import cv2
import numpy as np

from app.core.config import Settings

logger = logging.getLogger(__name__)

try:
    import onnxruntime as ort
except ImportError:  # pragma: no cover
    ort = None  # type: ignore


def l2_normalize(vec: np.ndarray) -> np.ndarray:
    """Return float32 L2-normalized embedding vector."""
    arr = np.asarray(vec, dtype=np.float32).reshape(-1)
    norm = float(np.linalg.norm(arr))
    if norm <= 1e-12:
        return arr
    return arr / norm


def cosine_similarity(a: np.ndarray, b: np.ndarray) -> float:
    """Compute cosine similarity in [-1.0, 1.0] for two embedding vectors."""
    na = l2_normalize(a)
    nb = l2_normalize(b)
    return float(np.clip(np.dot(na, nb), -1.0, 1.0))


def encode_embedding_b64(vec: np.ndarray) -> str:
    """Serialize float32 128-D vector to base64 (512 bytes)."""
    normed = l2_normalize(vec).astype(np.float32)
    return base64.b64encode(normed.tobytes()).decode("ascii")


def decode_embedding_b64(embedding_b64: str, expected_dim: int = 128) -> np.ndarray:
    """Deserialize base64 float32 embedding bytes."""
    raw = base64.b64decode(embedding_b64)
    vec = np.frombuffer(raw, dtype=np.float32).copy()
    if vec.shape[0] != expected_dim:
        raise ValueError(f"Expected {expected_dim}-D embedding, got {vec.shape[0]}-D.")
    return l2_normalize(vec)


class FaceRecognizer:
    """Extracts 128-D L2-normalized OpenCV SFace embeddings (Apache 2.0)."""

    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self.model_path: Path = settings.sface_model_path
        self.embedding_dim = settings.embedding_dim
        self.model_loaded = False
        self.backend = "unavailable"
        self._sface_cv = None
        self._sface_ort = None
        self._init_model()

    def _init_model(self) -> None:
        if not self.model_path.exists():
            return

        if hasattr(cv2, "FaceRecognizerSF"):
            try:
                self._sface_cv = cv2.FaceRecognizerSF.create(str(self.model_path), "")
                self.model_loaded = True
                self.backend = "opencv_sface_2021dec"
                return
            except Exception as exc:  # pragma: no cover
                logger.warning("cv2.FaceRecognizerSF init failed, trying ONNX Runtime: %s", exc)

        if ort is not None:
            try:
                opts = ort.SessionOptions()
                opts.intra_op_num_threads = 2
                self._sface_ort = ort.InferenceSession(
                    str(self.model_path),
                    sess_options=opts,
                    providers=["CPUExecutionProvider"],
                )
                self.model_loaded = True
                self.backend = "ort_sface_2021dec"
            except Exception as exc:  # pragma: no cover
                logger.warning("ONNX Runtime SFace init failed: %s", exc)

    def extract_embedding(self, aligned_112_bgr: np.ndarray) -> np.ndarray:
        """Extract L2-normalized 128-D embedding from an aligned 112x112 face crop."""
        if aligned_112_bgr.shape[:2] != (112, 112):
            aligned_112_bgr = cv2.resize(aligned_112_bgr, (112, 112), interpolation=cv2.INTER_LINEAR)

        if self._sface_cv is not None:
            feat = self._sface_cv.feature(aligned_112_bgr)
            return l2_normalize(feat.reshape(-1)[: self.embedding_dim])

        if self._sface_ort is not None:
            rgb = cv2.cvtColor(aligned_112_bgr, cv2.COLOR_BGR2RGB).astype(np.float32)
            tensor = np.transpose((rgb - 127.5) / 128.0, (2, 0, 1))[None, ...]
            inp_name = self._sface_ort.get_inputs()[0].name
            out = self._sface_ort.run(None, {inp_name: tensor})[0]
            return l2_normalize(np.asarray(out, dtype=np.float32).reshape(-1)[: self.embedding_dim])

        raise RuntimeError(
            f"SFace model weights not found at '{self.model_path}'. Run scripts/download_models.py."
        )
