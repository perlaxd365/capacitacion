from __future__ import annotations

import logging
from typing import Any
import httpx

logger = logging.getLogger(__name__)


class BridgeError(RuntimeError):
    pass


class BridgeClient:
    def __init__(self, url: str, token: str, timeout: float = 35.0) -> None:
        self._url = url
        self._token = token
        self._timeout = timeout

    def call(self, action: str, payload: dict[str, Any] | None = None) -> dict[str, Any]:
        body = {"action": action}
        body.update(payload or {})
        try:
            response = httpx.post(
                self._url,
                json=body,
                headers={
                    "Authorization": f"Bearer {self._token}",
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                },
                timeout=self._timeout,
            )
        except httpx.HTTPError as exc:
            raise BridgeError(f"No se pudo conectar con Bahía: {exc}") from exc

        if response.status_code == 401:
            raise BridgeError("Token del puente rechazado por Bahía.")
        if response.status_code >= 400:
            detail = ""
            try:
                data = response.json()
                detail = str(data.get("error") or "")
            except ValueError:
                pass
            suffix = f": {detail[:300]}" if detail else ""
            raise BridgeError(f"El puente respondió HTTP {response.status_code}{suffix}")

        try:
            data = response.json()
        except ValueError as exc:
            raise BridgeError("El puente devolvió una respuesta no válida.") from exc

        if not isinstance(data, dict):
            raise BridgeError("Respuesta inesperada del puente.")

        return data
