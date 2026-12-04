"""Application configuration via pydantic-settings."""

from functools import lru_cache
from pathlib import Path
from typing import Optional

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    """Runtime settings for the CTTC biometric AI microservice."""

    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )

    service_name: str = "cttc-ai-biometric-service"
    environment: str = "production"
    host: str = "0.0.0.0"
    port: int = 8001
    log_level: str = "info"

    # Service-to-service HMAC authentication
    ai_hmac_secret: str = "dev-insecure-change-me-in-production"
    hmac_timestamp_window_seconds: int = 5
    nonce_ttl_seconds: int = 60
    require_hmac_auth: bool = True

    # Optional Redis for distributed nonce replay defense across Uvicorn workers
    redis_url: Optional[str] = None

    # Local paths
    models_dir: str = "./models"
    vector_store_dir: str = "./data/faiss"
    vector_encryption_key: Optional[str] = None

    # Vector configuration (OpenCV SFace 128-D)
    embedding_dim: int = 128

    # Liveness & Matching Thresholds (Blueprint Sec 7.3, 7.4, 11.3)
    min_liveness_score: float = 0.85
    min_enrollment_liveness_score: float = 0.90
    min_face_match_1to1: float = 0.40
    min_face_match_1ton: float = 0.48
    twin_margin_min: float = 0.08
    duplicate_hard_threshold: float = 0.58
    duplicate_soft_threshold: float = 0.42

    # Enrollment Quality Gate Thresholds
    min_laplacian_var: float = 100.0
    min_iod_px: float = 60.0
    min_bbox_px: int = 160
    max_yaw_deg: float = 12.0
    max_pitch_deg: float = 12.0
    max_roll_deg: float = 8.0
    min_illumination: float = 75.0
    max_illumination: float = 195.0
    max_lr_shadow_ratio: float = 1.6
    max_clipped_ratio: float = 0.30
    min_ear_open: float = 0.20

    @property
    def models_path(self) -> Path:
        return Path(self.models_dir)

    @property
    def vector_store_path(self) -> Path:
        return Path(self.vector_store_dir)

    @property
    def yunet_model_path(self) -> Path:
        return self.models_path / "face_detection_yunet_2023mar.onnx"

    @property
    def sface_model_path(self) -> Path:
        return self.models_path / "face_recognition_sface_2021dec.onnx"

    @property
    def anti_spoof_mn3_path(self) -> Path:
        return self.models_path / "anti-spoof-mn3.onnx"

    @property
    def minifasnet_v2_path(self) -> Path:
        return self.models_path / "2.7_80x80_MiniFASNetV2.onnx"

    @property
    def minifasnet_v1se_path(self) -> Path:
        return self.models_path / "4_0_0_80x80_MiniFASNetV1SE.onnx"

    @property
    def mediapipe_landmarker_path(self) -> Path:
        return self.models_path / "face_landmarker.task"


@lru_cache(maxsize=1)
def get_settings() -> Settings:
    """Return cached settings instance."""
    return Settings()
