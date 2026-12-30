from __future__ import annotations

import logging
import time
from typing import Any

from bahia_agent.bridge_client import BridgeClient, BridgeError
from bahia_agent.config import Config
from bahia_agent.llm.router import LlmRouter
from bahia_agent.prompts import redact_messages, system_prompt

logger = logging.getLogger(__name__)


class AgentOrchestrator:
    def __init__(self, config: Config, bridge: BridgeClient, router: LlmRouter) -> None:
        self._config = config
        self._bridge = bridge
        self._router = router
        self._catalog: dict[str, Any] | None = None

    def bootstrap(self) -> None:
        health = self._bridge.call("health")
        if not health.get("ok"):
            raise BridgeError("El puente de Bahía no respondió correctamente.")
        self._catalog = self._load_catalog()
        logger.info(
            "Puente Bahía OK. Cursos disponibles: %s. Pendientes: %s",
            self._catalog.get("course_count", 0),
            (health.get("runs") or {}).get("pending", 0),
        )

    def run_once(self) -> int:
        self._bridge.call("heartbeat", {"agent_id": self._config.agent_id, "metadata": {"service": "laptop"}})
        self._catalog = self._load_catalog()
        pulled = self._bridge.call(
            "claim",
            {"agent_id": self._config.agent_id, "limit": self._config.max_messages},
        )
        items = pulled.get("items") or []
        processed = 0

        for item in items:
            if not isinstance(item, dict) or not item.get("message"):
                continue

            try:
                self.process(item)
                processed += 1
            except Exception as exc:  # noqa: BLE001
                logger.exception("Falló el procesamiento del trabajo %s", item.get("run_id"))
                self._fail_safely(item, exc)

        return processed

    def process(self, item: dict[str, Any]) -> None:
        if not self._catalog:
            raise RuntimeError("El catálogo no fue cargado.")

        run_id = int(item["run_id"])
        started = time.monotonic()
        messages = self._build_messages(item)
        result = self._router.chat(messages, redactor=redact_messages)
        final_text = result.completion.content.strip()

        if not final_text:
            raise RuntimeError("El modelo no devolvió una respuesta.")

        self._bridge.call(
            "reply",
            {
                "agent_id": self._config.agent_id,
                "run_id": run_id,
                "body": final_text,
            },
        )

        try:
            self._bridge.call("mark_read", {"message_id": int(item["message"]["id"])})
        except BridgeError as exc:
            logger.warning("No se pudo marcar como leído: %s", exc)

        latency_ms = int((time.monotonic() - started) * 1000)
        self._bridge.call(
            "complete",
            {
                "agent_id": self._config.agent_id,
                "run_id": run_id,
                "provider": result.provider,
                "model": result.completion.model,
                "tokens_in": result.completion.prompt_tokens,
                "tokens_out": result.completion.completion_tokens,
                "cost": round(result.cost, 6),
                "latency_ms": latency_ms,
            },
        )
        logger.info(
            "Atendido run=%s provider=%s latency=%dms",
            run_id,
            result.provider,
            latency_ms,
        )

    def _build_messages(self, item: dict[str, Any]) -> list[dict[str, str]]:
        catalog = self._catalog or {}
        conversation = item.get("conversation") or {}
        mode = str(conversation.get("mode") or "commercial")
        current = item.get("message") or {}

        messages: list[dict[str, str]] = [{"role": "system", "content": system_prompt(catalog, mode)}]
        current_id = current.get("id")

        for entry in item.get("history") or []:
            if not isinstance(entry, dict) or entry.get("id") == current_id:
                continue

            body = str(entry.get("body") or "").strip()
            if not body:
                continue

            role = "assistant" if entry.get("direction") == "outbound" else "user"
            messages.append({"role": role, "content": body})

        current_body = str(current.get("body") or "").strip()
        if not current_body:
            current_body = f"[El cliente envió un mensaje de tipo {current.get('type') or 'desconocido'}]"

        messages.append({"role": "user", "content": current_body})
        return messages

    def _load_catalog(self) -> dict[str, Any]:
        response = self._bridge.call("catalog")
        catalog = response.get("catalog")
        if not isinstance(catalog, dict) or not catalog.get("courses"):
            raise BridgeError("El catálogo de cursos está vacío o mal formado.")
        return catalog

    def _fail_safely(self, item: dict[str, Any], exc: Exception) -> None:
        run_id = item.get("run_id")
        if not run_id:
            return

        try:
            self._bridge.call(
                "fail",
                {
                    "agent_id": self._config.agent_id,
                    "run_id": int(run_id),
                    "error": f"{exc.__class__.__name__}: {str(exc)[:500]}",
                    "retryable": True,
                },
            )
        except Exception:  # noqa: BLE001
            logger.exception("No se pudo cerrar como fallido el run %s", run_id)
