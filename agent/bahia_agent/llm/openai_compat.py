from __future__ import annotations

from dataclasses import dataclass
import httpx


class LLMError(RuntimeError):
    pass


@dataclass
class Completion:
    content: str
    usage: dict[str, int]
    model: str

    @property
    def prompt_tokens(self) -> int:
        return int(self.usage.get("prompt_tokens", 0) or 0)

    @property
    def completion_tokens(self) -> int:
        return int(self.usage.get("completion_tokens", 0) or 0)


class OpenAICompatClient:
    def __init__(self, name: str, base_url: str, model: str, api_key: str = "", timeout: float = 120.0, max_tokens: int = 900) -> None:
        self.name = name
        self._base_url = base_url.rstrip("/")
        self.model = model
        self._api_key = api_key
        self._timeout = timeout
        self._max_tokens = max_tokens

    def chat(self, messages: list[dict[str, str]]) -> Completion:
        payload = {
            "model": self.model,
            "messages": messages,
            "temperature": 0.25,
            "max_tokens": self._max_tokens,
            "stream": False,
        }
        headers = {"Content-Type": "application/json", "Accept": "application/json"}
        if self._api_key:
            headers["Authorization"] = f"Bearer {self._api_key}"

        try:
            response = httpx.post(
                f"{self._base_url}/chat/completions",
                json=payload,
                headers=headers,
                timeout=self._timeout,
            )
        except httpx.HTTPError as exc:
            raise LLMError(f"[{self.name}] No se pudo conectar con el modelo: {exc}") from exc

        if response.status_code >= 400:
            raise LLMError(f"[{self.name}] HTTP {response.status_code}: {response.text[:300]}")

        try:
            data = response.json()
        except ValueError as exc:
            raise LLMError(f"[{self.name}] Respuesta no válida.") from exc

        choices = data.get("choices") or []
        if not choices:
            raise LLMError(f"[{self.name}] Respuesta sin opciones.")

        message = choices[0].get("message") or {}
        usage = data.get("usage") or {}
        return Completion(
            content=str(message.get("content") or "").strip(),
            usage={
                "prompt_tokens": int(usage.get("prompt_tokens", 0) or 0),
                "completion_tokens": int(usage.get("completion_tokens", 0) or 0),
            },
            model=str(data.get("model") or self.model),
        )
