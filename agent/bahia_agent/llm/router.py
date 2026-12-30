from __future__ import annotations

from dataclasses import dataclass
import logging
from typing import Any, Callable

from bahia_agent.config import Config
from bahia_agent.llm.openai_compat import Completion, LLMError, OpenAICompatClient

logger = logging.getLogger(__name__)
Redactor = Callable[[list[dict[str, str]]], list[dict[str, str]]]


@dataclass
class LlmResult:
    completion: Completion
    provider: str
    cost: float


class LlmRouter:
    def __init__(self, config: Config) -> None:
        self._config = config
        self._clients = {
            "ollama": OpenAICompatClient(
                name="ollama",
                base_url=config.ollama_base_url,
                model=config.ollama_model,
                timeout=config.llm_timeout_seconds,
            ),
            "deepseek": OpenAICompatClient(
                name="deepseek",
                base_url=config.deepseek_base_url,
                model=config.deepseek_model,
                api_key=config.deepseek_api_key,
                timeout=config.llm_timeout_seconds,
                max_tokens=1000,
            ),
        }

    def chat(self, messages: list[dict[str, str]], redactor: Redactor | None = None) -> LlmResult:
        last_error: Exception | None = None
        for provider in self._order():
            client = self._clients[provider]
            if provider == "deepseek" and not client._api_key:
                continue
            payload = redactor(messages) if provider == "deepseek" and self._config.redact_for_remote and redactor else messages
            try:
                completion = client.chat(payload)
                if not completion.content:
                    raise LLMError(f"[{provider}] El modelo devolvió una respuesta vacía.")
                return LlmResult(completion=completion, provider=provider, cost=self._cost(provider, completion))
            except LLMError as exc:
                last_error = exc
                logger.warning("Modelo %s falló; probando alternativa: %s", provider, exc)

        raise LLMError(f"Ningún modelo pudo responder. Último error: {last_error}")

    def _order(self) -> list[str]:
        return ["deepseek", "ollama"] if self._config.llm_primary == "deepseek" else ["ollama", "deepseek"]

    def _cost(self, provider: str, completion: Completion) -> float:
        if provider != "deepseek":
            return 0.0
        prompt_cost = completion.prompt_tokens / 1_000_000 * self._config.deepseek_cost_input_per_m
        output_cost = completion.completion_tokens / 1_000_000 * self._config.deepseek_cost_output_per_m
        return round(prompt_cost + output_cost, 6)
