"""FAISS IndexFlatIP CPU vector store with hostel_id filtering and disk persistence."""

from __future__ import annotations

import base64
import hashlib
import hmac
import json
import os
import threading
from dataclasses import dataclass
from pathlib import Path
from typing import Dict, List, Optional

try:
    import faiss
except ImportError:
    faiss = None  # type: ignore
import numpy as np

from app.pipeline.recognizer import l2_normalize


@dataclass
class VectorPoint:
    """Single enrolled vector metadata record."""

    point_id: str
    student_id: int
    hostel_id: int
    pose_type: str
    is_centroid: bool = False


@dataclass
class SearchHit:
    """Cosine similarity search hit from FAISS."""

    point_id: str
    student_id: int
    hostel_id: int
    pose_type: str
    similarity: float


class FaissVectorStore:
    """Thread-safe FAISS IndexFlatIP store for 128-D L2-normalized SFace embeddings."""

    def __init__(
        self,
        store_dir: Path,
        dim: int = 128,
        encryption_key_hex: Optional[str] = None,
    ) -> None:
        self.store_dir = Path(store_dir)
        self.dim = dim
        self._enc_key = self._parse_key(encryption_key_hex)
        self._lock = threading.RLock()

        self._index = faiss.IndexFlatIP(self.dim) if faiss is not None else None
        self._vectors: Optional[np.ndarray] = None  # shape (N, dim) float32
        self._meta: List[VectorPoint] = []
        self._point_to_row: Dict[str, int] = {}

        self.store_dir.mkdir(parents=True, exist_ok=True)
        self.load()

    @staticmethod
    def _parse_key(key_hex: Optional[str]) -> Optional[bytes]:
        if not key_hex:
            return None
        cleaned = key_hex.strip()
        if len(cleaned) == 64:
            return bytes.fromhex(cleaned)
        return hashlib.sha256(cleaned.encode("utf-8")).digest()

    @property
    def count(self) -> int:
        with self._lock:
            return len(self._meta)

    def upsert(
        self,
        student_id: int,
        hostel_id: int,
        points: List[dict],
    ) -> int:
        """Upsert one or more embedding points for a student and persist to disk."""
        with self._lock:
            incoming_ids = {str(p["point_id"]) for p in points}
            kept_rows: List[int] = []
            kept_meta: List[VectorPoint] = []
            for idx, m in enumerate(self._meta):
                if m.point_id not in incoming_ids:
                    kept_rows.append(idx)
                    kept_meta.append(m)

            if self._vectors is not None and kept_rows:
                base_vecs = self._vectors[kept_rows]
            else:
                base_vecs = np.empty((0, self.dim), dtype=np.float32)

            new_vecs_list: List[np.ndarray] = []
            new_meta: List[VectorPoint] = []
            for p in points:
                vec = np.asarray(p["vector"], dtype=np.float32)
                if vec.shape != (self.dim,):
                    raise ValueError(f"Expected vector dimension {self.dim}, got {vec.shape}.")
                new_vecs_list.append(l2_normalize(vec))
                pose_type = str(p.get("pose_type", "CENTROID")).upper()
                new_meta.append(
                    VectorPoint(
                        point_id=str(p["point_id"]),
                        student_id=int(student_id),
                        hostel_id=int(hostel_id),
                        pose_type=pose_type,
                        is_centroid=bool(p.get("is_centroid", pose_type == "CENTROID")),
                    )
                )

            if new_vecs_list:
                new_mat = np.vstack(new_vecs_list).astype(np.float32)
                combined = np.vstack([base_vecs, new_mat]) if len(base_vecs) > 0 else new_mat
            else:
                combined = base_vecs

            self._rebuild_index(combined, kept_meta + new_meta)
            self.save()
            return len(new_meta)

    def delete_student(self, student_id: int) -> int:
        """Delete all vectors belonging to student_id and persist."""
        with self._lock:
            kept_rows = [idx for idx, m in enumerate(self._meta) if m.student_id != int(student_id)]
            deleted = len(self._meta) - len(kept_rows)
            if deleted == 0:
                return 0
            if self._vectors is not None and kept_rows:
                combined = self._vectors[kept_rows]
            else:
                combined = np.empty((0, self.dim), dtype=np.float32)
            kept_meta = [self._meta[idx] for idx in kept_rows]
            self._rebuild_index(combined, kept_meta)
            self.save()
            return deleted

    def get_student_vectors(self, student_id: int) -> List[np.ndarray]:
        """Return all stored normalized vectors for a student (1:1 verification)."""
        with self._lock:
            if self._vectors is None or len(self._meta) == 0:
                return []
            return [
                self._vectors[idx].copy()
                for idx, m in enumerate(self._meta)
                if m.student_id == int(student_id)
            ]

    def search(
        self,
        query_vector: np.ndarray,
        top_k: int = 5,
        hostel_id: Optional[int] = None,
        exclude_student_id: Optional[int] = None,
    ) -> List[SearchHit]:
        """Search FAISS IndexFlatIP with optional hostel_id and student exclusion filtering."""
        with self._lock:
            n_total = self._index.ntotal if (self._index is not None and faiss is not None) else (len(self._vectors) if self._vectors is not None else 0)
            if n_total == 0 or self._vectors is None:
                return []

            q = l2_normalize(query_vector).astype(np.float32).reshape(1, self.dim)
            eligible_ids = [
                idx
                for idx, m in enumerate(self._meta)
                if (hostel_id is None or m.hostel_id == int(hostel_id))
                and (exclude_student_id is None or m.student_id != int(exclude_student_id))
            ]
            if not eligible_ids:
                return []

            k = min(top_k, len(eligible_ids))
            if self._index is not None and faiss is not None:
                if len(eligible_ids) == self._index.ntotal:
                    scores, indices = self._index.search(q, k)
                    raw_pairs = list(zip(scores[0], indices[0]))
                else:
                    sel = faiss.IDSelectorBatch(np.array(eligible_ids, dtype=np.int64))
                    params = faiss.SearchParameters(sel=sel)
                    scores, indices = self._index.search(q, k, params=params)
                    raw_pairs = list(zip(scores[0], indices[0]))
            else:
                subset = self._vectors[eligible_ids]
                sims = np.dot(subset, q.T).flatten()
                order = np.argsort(-sims)[:k]
                raw_pairs = [(float(sims[i]), eligible_ids[i]) for i in order]

            hits: List[SearchHit] = []
            for score, idx in raw_pairs:
                if idx < 0 or idx >= len(self._meta):
                    continue
                meta = self._meta[int(idx)]
                hits.append(
                    SearchHit(
                        point_id=meta.point_id,
                        student_id=meta.student_id,
                        hostel_id=meta.hostel_id,
                        pose_type=meta.pose_type,
                        similarity=float(np.clip(score, -1.0, 1.0)),
                    )
                )
            return hits

    def _rebuild_index(self, vectors: np.ndarray, meta: List[VectorPoint]) -> None:
        if faiss is not None:
            self._index = faiss.IndexFlatIP(self.dim)
        else:
            self._index = None
        if len(vectors) > 0:
            vecs = np.ascontiguousarray(vectors, dtype=np.float32)
            if self._index is not None and faiss is not None:
                self._index.add(vecs)
            self._vectors = vecs
        else:
            self._vectors = None
        self._meta = meta
        self._point_to_row = {m.point_id: idx for idx, m in enumerate(meta)}

    def save(self) -> None:
        """Persist FAISS binary index + metadata (encrypted if VECTOR_ENCRYPTION_KEY set)."""
        with self._lock:
            index_path = self.store_dir / "faiss.index"
            meta_path = self.store_dir / "metadata.json"
            enc_path = self.store_dir / "store.enc"

            serialized_meta = json.dumps(
                [
                    {
                        "point_id": m.point_id,
                        "student_id": m.student_id,
                        "hostel_id": m.hostel_id,
                        "pose_type": m.pose_type,
                        "is_centroid": m.is_centroid,
                    }
                    for m in self._meta
                ],
                separators=(",", ":"),
            )

            if self._enc_key is not None:
                vecs_b64 = ""
                if self._vectors is not None and len(self._vectors) > 0:
                    vecs_b64 = base64.b64encode(self._vectors.tobytes()).decode("ascii")
                envelope_plain = json.dumps(
                    {"meta": json.loads(serialized_meta), "vectors_b64": vecs_b64},
                    separators=(",", ":"),
                ).encode("utf-8")
                blob = self._seal_envelope(envelope_plain, self._enc_key)
                tmp = enc_path.with_suffix(".enc.tmp")
                tmp.write_bytes(blob)
                tmp.replace(enc_path)
                return

            tmp_meta = meta_path.with_suffix(".json.tmp")
            if faiss is not None and self._index is not None:
                tmp_idx = index_path.with_suffix(".index.tmp")
                faiss.write_index(self._index, str(tmp_idx))
                tmp_idx.replace(index_path)
            elif self._vectors is not None:
                np.save(str(self.store_dir / "vectors.npy"), self._vectors)
            tmp_meta.write_text(serialized_meta, encoding="utf-8")
            tmp_meta.replace(meta_path)

    def load(self) -> None:
        """Load persisted FAISS index + metadata from disk if present."""
        with self._lock:
            enc_path = self.store_dir / "store.enc"
            index_path = self.store_dir / "faiss.index"
            meta_path = self.store_dir / "metadata.json"

            if self._enc_key is not None and enc_path.exists():
                plain = self._open_envelope(enc_path.read_bytes(), self._enc_key)
                payload = json.loads(plain.decode("utf-8"))
                meta = [VectorPoint(**item) for item in payload.get("meta", [])]
                vecs_b64 = payload.get("vectors_b64", "")
                if vecs_b64 and meta:
                    raw = base64.b64decode(vecs_b64)
                    vecs = np.frombuffer(raw, dtype=np.float32).reshape(len(meta), self.dim).copy()
                else:
                    vecs = np.empty((0, self.dim), dtype=np.float32)
                self._rebuild_index(vecs, meta)
                return

            if index_path.exists() and meta_path.exists() and faiss is not None:
                loaded_idx = faiss.read_index(str(index_path))
                raw_meta = json.loads(meta_path.read_text(encoding="utf-8"))
                meta = [VectorPoint(**item) for item in raw_meta]
                n = loaded_idx.ntotal
                if n > 0:
                    vecs = np.vstack([loaded_idx.reconstruct(i) for i in range(n)]).astype(np.float32)
                else:
                    vecs = np.empty((0, self.dim), dtype=np.float32)
                self._rebuild_index(vecs, meta)
            elif (self.store_dir / "vectors.npy").exists() and meta_path.exists():
                raw_meta = json.loads(meta_path.read_text(encoding="utf-8"))
                meta = [VectorPoint(**item) for item in raw_meta]
                vecs = np.load(str(self.store_dir / "vectors.npy"))
                self._rebuild_index(vecs, meta)

    @staticmethod
    def _seal_envelope(plaintext: bytes, key: bytes) -> bytes:
        """Encrypt + authenticate disk payload using CTR-HMAC stream (stdlib-only fallback)."""
        nonce = os.urandom(16)
        keystream = bytearray()
        counter = 0
        while len(keystream) < len(plaintext):
            block = hashlib.sha256(key + nonce + counter.to_bytes(4, "big")).digest()
            keystream.extend(block)
            counter += 1
        ciphertext = bytes(a ^ b for a, b in zip(plaintext, keystream[: len(plaintext)]))
        tag = hmac.new(key, nonce + ciphertext, hashlib.sha256).digest()
        return nonce + tag + ciphertext

    @staticmethod
    def _open_envelope(blob: bytes, key: bytes) -> bytes:
        if len(blob) < 48:
            raise ValueError("Corrupted encrypted vector store.")
        nonce = blob[:16]
        tag = blob[16:48]
        ciphertext = blob[48:]
        expected_tag = hmac.new(key, nonce + ciphertext, hashlib.sha256).digest()
        if not hmac.compare_digest(tag, expected_tag):
            raise ValueError("Vector store integrity check failed.")
        keystream = bytearray()
        counter = 0
        while len(keystream) < len(ciphertext):
            block = hashlib.sha256(key + nonce + counter.to_bytes(4, "big")).digest()
            keystream.extend(block)
            counter += 1
        return bytes(a ^ b for a, b in zip(ciphertext, keystream[: len(ciphertext)]))
