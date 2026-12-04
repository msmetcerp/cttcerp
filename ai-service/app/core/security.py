"""Internal service-to-service HMAC-SHA256 authentication & replay defense.

Implements Laravel <-> FastAPI contract (Blueprint Section 12.3):
  - X-Service-Timestamp: UTC epoch seconds
  - X-Service-Nonce: Unique single-use request nonce (UUIDv4 / hex)
  - X-Service-Signature: HMAC-SHA256(secret, method + path + timestamp + nonce + sha256(body))
  - Replay window: <= 5 seconds + atomic single-use nonce consumption
"""

from __future__ import annotations

import hashlib
import hmac
import threading
import time
from collections import OrderedDict
from typing import Optional

from fastapi import Depends, Header, HTTPException, Request, status

from app.core.config import Settings, get_settings

try:
    import redis  # type: ignore
except ImportError:  # pragma: no cover - optional dependency fallback
    redis = None


class InMemoryNonceStore:
    """Thread-safe TTL nonce cache for single-process deployments and tests."""

    def __init__(self, max_entries: int = 100_000) -> None:
        self._lock = threading.Lock()
        self._entries: OrderedDict[str, float] = OrderedDict()
        self._max_entries = max_entries

    def consume_once(self, nonce: str, ttl_seconds: int) -> bool:
        """Return True if nonce is unseen and atomically record it; False on replay."""
        now = time.monotonic()
        expires_at = now + ttl_seconds
        with self._lock:
            self._evict_expired(now)
            if nonce in self._entries:
                return False
            self._entries[nonce] = expires_at
            while len(self._entries) > self._max_entries:
                self._entries.popitem(last=False)
            return True

    def _evict_expired(self, now: float) -> None:
        expired_keys = [k for k, exp in self._entries.items() if exp <= now]
        for key in expired_keys:
            self._entries.pop(key, None)


class RedisNonceStore:
    """Distributed atomic SET NX EX nonce store backed by Redis."""

    def __init__(self, redis_url: str, fallback: InMemoryNonceStore) -> None:
        self._fallback = fallback
        self._client = None
        if redis is not None:
            self._client = redis.Redis.from_url(redis_url, decode_responses=True)

    def consume_once(self, nonce: str, ttl_seconds: int) -> bool:
        if self._client is None:
            return self._fallback.consume_once(nonce, ttl_seconds)
        try:
            was_set = self._client.set(
                f"ai:svc_nonce:{nonce}",
                "1",
                nx=True,
                ex=ttl_seconds,
            )
            return bool(was_set)
        except Exception:
            return self._fallback.consume_once(nonce, ttl_seconds)


class NonceReplayGuard:
    """Facade selecting Redis or in-memory nonce replay store."""

    def __init__(self, redis_url: Optional[str] = None) -> None:
        self._memory = InMemoryNonceStore()
        self._redis = RedisNonceStore(redis_url, self._memory) if redis_url else None

    def consume_once(self, nonce: str, ttl_seconds: int) -> bool:
        if self._redis is not None:
            return self._redis.consume_once(nonce, ttl_seconds)
        return self._memory.consume_once(nonce, ttl_seconds)


_nonce_guard: Optional[NonceReplayGuard] = None
_guard_lock = threading.Lock()


def get_nonce_guard(settings: Settings = Depends(get_settings)) -> NonceReplayGuard:
    """Return singleton NonceReplayGuard instance."""
    global _nonce_guard
    with _guard_lock:
        if _nonce_guard is None:
            _nonce_guard = NonceReplayGuard(settings.redis_url)
        return _nonce_guard


def reset_nonce_guard_for_tests() -> None:
    """Reset the singleton nonce guard (used by unit tests)."""
    global _nonce_guard
    with _guard_lock:
        _nonce_guard = NonceReplayGuard(None)


def compute_service_signature(
    secret: str,
    method: str,
    path: str,
    timestamp: str,
    nonce: str,
    body: bytes,
) -> str:
    """Compute canonical HMAC-SHA256 hex digest matching Laravel FaceAuthGatewayService."""
    body_sha256 = hashlib.sha256(body).hexdigest()
    canonical = f"{method.upper()}{path}{timestamp}{nonce}{body_sha256}"
    return hmac.new(
        secret.encode("utf-8"),
        canonical.encode("utf-8"),
        hashlib.sha256,
    ).hexdigest()


async def verify_internal_hmac(
    request: Request,
    x_service_timestamp: Optional[str] = Header(default=None, alias="X-Service-Timestamp"),
    x_service_nonce: Optional[str] = Header(default=None, alias="X-Service-Nonce"),
    x_service_signature: Optional[str] = Header(default=None, alias="X-Service-Signature"),
    settings: Settings = Depends(get_settings),
    nonce_guard: NonceReplayGuard = Depends(get_nonce_guard),
) -> None:
    """FastAPI dependency enforcing HMAC-SHA256, 5s freshness window, and nonce uniqueness."""
    if not settings.require_hmac_auth:
        return

    if not x_service_timestamp or not x_service_nonce or not x_service_signature:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error_code": "MISSING_SERVICE_AUTH_HEADERS",
                "message": "X-Service-Timestamp, X-Service-Nonce, and X-Service-Signature are required.",
            },
        )

    try:
        req_ts = float(x_service_timestamp)
    except ValueError as exc:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error_code": "INVALID_TIMESTAMP",
                "message": "X-Service-Timestamp must be a valid UTC epoch timestamp.",
            },
        ) from exc

    now_ts = time.time()
    if abs(now_ts - req_ts) > settings.hmac_timestamp_window_seconds:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error_code": "TIMESTAMP_WINDOW_EXCEEDED",
                "message": f"Request timestamp outside +/-{settings.hmac_timestamp_window_seconds}s window.",
            },
        )

    body = await request.body()
    expected_sig = compute_service_signature(
        secret=settings.ai_hmac_secret,
        method=request.method,
        path=request.url.path,
        timestamp=x_service_timestamp,
        nonce=x_service_nonce,
        body=body,
    )

    provided_sig = x_service_signature.strip()
    if provided_sig.lower().startswith("sha256="):
        provided_sig = provided_sig[7:]

    if not hmac.compare_digest(expected_sig.lower(), provided_sig.lower()):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error_code": "INVALID_HMAC_SIGNATURE",
                "message": "HMAC-SHA256 signature verification failed.",
            },
        )

    if len(x_service_nonce.strip()) < 8 or not nonce_guard.consume_once(
        x_service_nonce.strip(),
        settings.nonce_ttl_seconds,
    ):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error_code": "NONCE_REPLAYED",
                "message": "Service request nonce has already been consumed or is invalid.",
            },
        )
