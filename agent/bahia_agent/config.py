from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path

from dotenv import load_dotenv


def _bool(value: str | None, default: bool = False) -> bool:
    if value is None:
        return default
    return value.strip().lower() in {"1", "true", "yes", "si", "sí", "on"}


def _int(value: str | None, default: int) -> int:
    try:
        return int(str(value).strip())
    except (TypeError, ValueError):
        return default


def _float(value: str | None, default: float) -> float:
    try:
        return float(str(value).strip())
    except (TypeError, ValueError):
        return default


@dataclass(frozen=True)
class Config:
    bridge_url: str
    bridge_token: str
    agent_id: str
    poll_seconds: int
    max_messages: int
    llm_primary: str
    ollama_base_url: str
    ollama_model: str
    deepseek_base_url: str
    deepseek_api_key: str
    deepseek_model: str
    deepseek_cost_input_per_m: float
    deepseek_cost_output_per_m: float
    llm_timeout_seconds: int
    redact_for_remote: bool
    log_level: str

    @classmethod
    def load(cls, env_file: str | Path | None = None) -> "Config":
        load_dotenv(Path(env_file) if env_file else Path(__file__).resolve().parent.parent / ".env")

        return cls(
            bridge_url=os.getenv(
                "BAHIA_BRIDGE_URL",
                "https://capacitacion.clinica-bahia.com/api/ai-bridge.php",
            ).rstrip("/"),
            bridge_token=os.getenv("BAHIA_BRIDGE_TOKEN", "").strip(),
            agent_id=os.getenv("AGENT_ID", "laptop-bahia").strip() or "laptop-bahia",
            poll_seconds=max(_int(os.getenv("AGENT_POLL_SECONDS"), 5), 1),
            max_messages=min(max(_int(os.getenv("AGENT_MAX_MESSAGES"), 5), 1), 20),
            llm_primary=os.getenv("LLM_PRIMARY", "deepseek").strip().lower() or "deepseek",
            ollama_base_url=os.getenv("OLLAMA_BASE_URL", "http://127.0.0.1:11434/v1").rstrip("/"),
            ollama_model=os.getenv("OLLAMA_MODEL", "qwen2.5:3b").strip(),
            deepseek_base_url=os.getenv("DEEPSEEK_BASE_URL", "https://api.deepseek.com/v1").rstrip("/"),
            deepseek_api_key=os.getenv("DEEPSEEK_API_KEY", "").strip(),
            deepseek_model=os.getenv("DEEPSEEK_MODEL", "deepseek-chat").strip(),
            deepseek_cost_input_per_m=_float(os.getenv("DEEPSEEK_COST_INPUT_PER_M"), 0.28),
            deepseek_cost_output_per_m=_float(os.getenv("DEEPSEEK_COST_OUTPUT_PER_M"), 0.42),
            llm_timeout_seconds=max(_int(os.getenv("LLM_TIMEOUT_SECONDS"), 120), 10),
            redact_for_remote=_bool(os.getenv("REDACT_FOR_REMOTE"), True),
            log_level=os.getenv("LOG_LEVEL", "INFO").strip().upper() or "INFO",
        )

    def validate(self) -> None:
        if len(self.bridge_token) < 32:
            raise ValueError("Falta BAHIA_BRIDGE_TOKEN (debe tener 32+ caracteres).")
        if self.llm_primary == "deepseek" and not self.deepseek_api_key:
            raise ValueError("LLM_PRIMARY=deepseek requiere DEEPSEEK_API_KEY.")
