# CTTC Smart Attendance Biometric & Liveness Microservice (`ai-service`)

100% Open-Source, Self-Hosted, Unlimited-Use Biometric Pipeline (Option A Blueprint).

## Permissive Open-Source Stack (`₹0` Licensing, Zero Per-Call Fees)
- **API Framework:** FastAPI + Uvicorn (`MIT`)
- **Face Detection & 5-Point Alignment:** OpenCV YuNet `face_detection_yunet_2023mar.onnx` (`MIT`)
- **Face Recognition (128-D):** OpenCV SFace `face_recognition_sface_2021dec.onnx` (`Apache 2.0`)
- **Active Liveness & 3D Landmarks:** Google MediaPipe Face Landmarker `face_landmarker.task` (`Apache 2.0`)
- **Passive Anti-Spoofing (PAD) Ensemble:** ONNX Runtime (`MIT`) with OpenVINO `anti-spoof-mn3` (`MIT`) + Silent-Face `MiniFASNet` (`Apache 2.0`) + OpenCV FFT moiré / specular heuristic fallback
- **Vector Store:** FAISS `IndexFlatIP` (`MIT`) with `hostel_id` filtering & disk persistence

## Quick Start

```bash
cd ai-service
python -m venv .venv
source .venv/bin/activate  # Windows: .venv\Scripts\activate
pip install -r requirements.txt
cp .env.example .env

# Download open-source models with SHA-256 verification
python scripts/download_models.py --models-dir ./models

# Run service
uvicorn app.main:app --host 0.0.0.0 --port 8001
```

## Internal HMAC-SHA256 Authentication

All `/internal/v1/*` biometric and vector endpoints (except `/internal/v1/health` and `/metrics`) verify:
- `X-Service-Timestamp`: UTC epoch seconds (must be within `±5s`)
- `X-Service-Nonce`: Single-use nonce (rejected if replayed)
- `X-Service-Signature`: `HMAC_SHA256(AI_HMAC_SECRET, METHOD + PATH + TIMESTAMP + NONCE + SHA256_HEX(BODY))`

## Running Tests

```bash
pytest -v
```
