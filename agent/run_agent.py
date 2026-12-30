#!/usr/bin/env python3
"""Agente local para Capacitaciones Médicas Bahía."""

from __future__ import annotations

import argparse
import logging
import signal
import sys
import time

from bahia_agent.bridge_client import BridgeClient
from bahia_agent.config import Config
from bahia_agent.llm.router import LlmRouter
from bahia_agent.orchestrator import AgentOrchestrator

logger = logging.getLogger("bahia_agent")


class _Stop:
    stopped = False

    def handler(self, *_args: object) -> None:
        self.stopped = True
        logger.info("Detención solicitada; terminando el trabajo actual.")


def main() -> int:
    parser = argparse.ArgumentParser(description="Agente local de Capacitaciones Médicas Bahía")
    parser.add_argument("--once", action="store_true", help="Procesa una tanda y termina.")
    parser.add_argument("--check", action="store_true", help="Valida el puente y carga el catálogo.")
    args = parser.parse_args()

    config = Config.load()
    logging.basicConfig(
        level=getattr(logging, config.log_level, logging.INFO),
        format="%(asctime)s %(levelname)s %(name)s :: %(message)s",
    )

    try:
        config.validate()
        bridge = BridgeClient(config.bridge_url, config.bridge_token)
        orchestrator = AgentOrchestrator(config, bridge, LlmRouter(config))
        orchestrator.bootstrap()
    except Exception as exc:  # noqa: BLE001
        logger.error("No se pudo inicializar el agente: %s", exc)
        return 2

    if args.check:
        logger.info("Conexión Bahía OK en %s", config.bridge_url)
        return 0

    if args.once:
        processed = orchestrator.run_once()
        logger.info("Tanda completada: %d mensaje(s) procesado(s).", processed)
        return 0

    stop = _Stop()
    signal.signal(signal.SIGINT, stop.handler)
    signal.signal(signal.SIGTERM, stop.handler)
    backoff = 5
    logger.info("Agente Bahía en marcha (poll=%ss, modelo=%s).", config.poll_seconds, config.llm_primary)

    while not stop.stopped:
        try:
            processed = orchestrator.run_once()
            backoff = 5
            if processed == 0:
                time.sleep(config.poll_seconds)
        except Exception as exc:  # noqa: BLE001
            logger.error("Error en el ciclo del agente: %s. Reintento en %ss.", exc, backoff)
            time.sleep(backoff)
            backoff = min(backoff * 2, 60)

    logger.info("Agente detenido.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
