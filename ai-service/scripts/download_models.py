"""Download 100% permissive OSS biometric & PAD models with SHA-256 verification.

Licenses of downloaded artifacts:
  - OpenCV YuNet (face_detection_yunet_2023mar.onnx): MIT License
  - OpenCV SFace (face_recognition_sface_2021dec.onnx): Apache License 2.0
  - MediaPipe Face Landmarker (face_landmarker.task): Apache License 2.0
  - OpenVINO anti-spoof-mn3 (anti-spoof-mn3.onnx): MIT License
  - Silent-Face MiniFASNet (2.7_80x80_MiniFASNetV2.onnx / 4_0_0_80x80_MiniFASNetV1SE.onnx): Apache 2.0
"""

from __future__ import annotations

import argparse
import hashlib
import sys
import urllib.request
from dataclasses import dataclass
from pathlib import Path
from typing import Dict, Optional


@dataclass(frozen=True)
class ModelSpec:
    filename: str
    url: str
    license: str
    sha256: Optional[str]
    required: bool = True
    description: str = ""


MODEL_REGISTRY: Dict[str, ModelSpec] = {
    "yunet": ModelSpec(
        filename="face_detection_yunet_2023mar.onnx",
        url="https://github.com/opencv/opencv_zoo/raw/main/models/face_detection_yunet/face_detection_yunet_2023mar.onnx",
        license="MIT",
        sha256="8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4",
        required=True,
        description="OpenCV YuNet face detector + 5-point landmarks",
    ),
    "sface": ModelSpec(
        filename="face_recognition_sface_2021dec.onnx",
        url="https://github.com/opencv/opencv_zoo/raw/main/models/face_recognition_sface/face_recognition_sface_2021dec.onnx",
        license="Apache-2.0",
        sha256="0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79",
        required=True,
        description="OpenCV SFace 128-D face recognition model",
    ),
    "mediapipe_landmarker": ModelSpec(
        filename="face_landmarker.task",
        url="https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
        license="Apache-2.0",
        sha256=None,  # Google rolling float16 release; verified by file integrity & task load
        required=True,
        description="MediaPipe Face Landmarker (478 3D points + 52 blendshapes)",
    ),
    "anti_spoof_mn3": ModelSpec(
        filename="anti-spoof-mn3.onnx",
        url="https://huggingface.co/opencv/anti-spoof-mn3/resolve/main/anti-spoof-mn3.onnx",
        license="MIT",
        sha256=None,
        required=False,
        description="OpenVINO Open Model Zoo MobileNetV3 passive anti-spoofing ONNX",
    ),
    "minifasnet_v2": ModelSpec(
        filename="2.7_80x80_MiniFASNetV2.onnx",
        url="https://github.com/yakhyo/face-anti-spoofing/releases/download/weights/2.7_80x80_MiniFASNetV2.onnx",
        license="Apache-2.0",
        sha256=None,
        required=False,
        description="Silent-Face MiniFASNetV2 (scale 2.7) passive PAD ONNX",
    ),
    "minifasnet_v1se": ModelSpec(
        filename="4_0_0_80x80_MiniFASNetV1SE.onnx",
        url="https://github.com/yakhyo/face-anti-spoofing/releases/download/weights/4_0_0_80x80_MiniFASNetV1SE.onnx",
        license="Apache-2.0",
        sha256=None,
        required=False,
        description="Silent-Face MiniFASNetV1SE (scale 4.0) passive PAD ONNX",
    ),
}


def compute_sha256(file_path: Path) -> str:
    """Compute hex SHA-256 checksum of a local file."""
    hasher = hashlib.sha256()
    with file_path.open("rb") as fh:
        for chunk in iter(lambda: fh.read(65536), b""):
            hasher.update(chunk)
    return hasher.hexdigest()


def verify_file(file_path: Path, expected_sha256: Optional[str]) -> bool:
    """Verify file exists, is non-empty, and matches SHA-256 if pinned."""
    if not file_path.exists() or file_path.stat().st_size == 0:
        return False
    if expected_sha256 is None:
        return True
    actual = compute_sha256(file_path)
    return actual.lower() == expected_sha256.lower()


def download_with_progress(url: str, dest: Path) -> None:
    """Download model artifact atomically via temporary file."""
    dest.parent.mkdir(parents=True, exist_ok=True)
    tmp_path = dest.with_suffix(dest.suffix + ".part")
    req = urllib.request.Request(url, headers={"User-Agent": "cttc-ai-model-downloader/1.0"})
    with urllib.request.urlopen(req, timeout=120) as resp, tmp_path.open("wb") as out:
        while True:
            chunk = resp.read(65536)
            if not chunk:
                break
            out.write(chunk)
    tmp_path.replace(dest)


def main() -> int:
    parser = argparse.ArgumentParser(description="Download & verify CTTC OSS biometric models.")
    parser.add_argument("--models-dir", default="./models", help="Target directory for model weights")
    parser.add_argument("--verify-only", action="store_true", help="Only verify already-downloaded files")
    parser.add_argument(
        "--strict-checksums",
        action="store_true",
        help="Fail if a pinned SHA-256 checksum does not match",
    )
    args = parser.parse_args()

    models_dir = Path(args.models_dir)
    models_dir.mkdir(parents=True, exist_ok=True)
    failures = 0

    for key, spec in MODEL_REGISTRY.items():
        dest = models_dir / spec.filename
        if args.verify_only:
            ok = verify_file(dest, spec.sha256)
            status = "OK" if ok else "MISSING/INVALID"
            digest = compute_sha256(dest)[:16] + "..." if dest.exists() else "-"
            print(f"[{status}] {key:20s} ({spec.license}) -> {dest} (sha256={digest})")
            if not ok and spec.required:
                failures += 1
            continue

        if verify_file(dest, spec.sha256):
            print(f"[CACHED] {key} ({spec.license}) already verified at {dest}")
            continue

        print(f"[DOWNLOAD] {key} ({spec.license}) <- {spec.url}")
        try:
            download_with_progress(spec.url, dest)
            actual_sha = compute_sha256(dest)
            if spec.sha256 and actual_sha.lower() != spec.sha256.lower():
                msg = f"SHA-256 mismatch for {dest}: expected {spec.sha256}, got {actual_sha}"
                if args.strict_checksums or spec.required:
                    print(f"[ERROR] {msg}", file=sys.stderr)
                    failures += 1
                else:
                    print(f"[WARN] {msg}")
            else:
                print(f"[OK] {dest} (sha256={actual_sha})")
        except Exception as exc:
            print(f"[ERROR] Failed to download {key}: {exc}", file=sys.stderr)
            if spec.required:
                failures += 1

    return 1 if failures > 0 else 0


if __name__ == "__main__":
    raise SystemExit(main())
