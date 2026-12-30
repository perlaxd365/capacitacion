# Agente de Capacitaciones Médicas Bahía

Agente local para responder consultas de WhatsApp sobre los cursos publicados en
https://capacitacion.clinica-bahia.com/ usando DeepSeek.

## Flujo

1. Meta envía los mensajes al webhook /api/whatsapp-webhook.php.
2. El puente /api/ai-bridge.php los guarda en MySQL y administra la cola.
3. El agente local reclama el trabajo, consulta el catálogo estructurado y
   responde con DeepSeek.
4. La respuesta se envía por WhatsApp Cloud API y se registra su estado.

El catálogo que responde el agente vive en app/Ai/CourseCatalog.php.
Si cambian precios, horarios o fechas en la web, actualizar ese archivo.

## Requisitos

- Python 3.11 o superior.
- Acceso SSH al servidor de capacitación para leer el token del puente.
- Credencial DeepSeek configurada en esta laptop.

## Uso

    .\.venv\Scripts\Activate.ps1
    .\start-agent.ps1 -Check
    .\start-agent.ps1 -Once
    .\start-agent.ps1
    .\start-agent.ps1 -Background

El agente no inscribe alumnos ni procesa pagos automáticamente. Para registrarse,
orienta al formulario seguro de la web.
