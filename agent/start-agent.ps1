[CmdletBinding()]
param(
    [switch]$Check,
    [switch]$Once,
    [switch]$Background
)

$ErrorActionPreference = "Stop"
$agentRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$python = Join-Path $agentRoot ".venv\Scripts\python.exe"

if (-not (Test-Path $python)) {
    throw "No se encontro el entorno Python. Ejecuta: python -m venv .venv; .\.venv\Scripts\pip.exe install -r requirements.txt"
}

if ($Check -and $Once) {
    throw "Usa -Check o -Once, no ambos."
}

if ($Background -and ($Check -or $Once)) {
    throw "-Background solo se usa para el bucle continuo."
}

if (-not $env:DEEPSEEK_API_KEY) {
    $codexConfig = Join-Path $HOME ".codex\config.toml"

    if (Test-Path $codexConfig) {
        $configText = Get-Content -LiteralPath $codexConfig -Raw
        $match = [regex]::Match($configText, 'experimental_bearer_token\s*=\s*["'']([^"'']+)["'']')

        if ($match.Success) {
            $env:DEEPSEEK_API_KEY = $match.Groups[1].Value
        }
    }
}

if (-not $env:BAHIA_BRIDGE_TOKEN) {
    $envFile = Join-Path $agentRoot ".env"

    if (Test-Path $envFile) {
        $tokenLine = Get-Content -LiteralPath $envFile | Where-Object { $_ -match '^BAHIA_BRIDGE_TOKEN=' } | Select-Object -First 1

        if ($tokenLine) {
            $env:BAHIA_BRIDGE_TOKEN = ($tokenLine -replace '^BAHIA_BRIDGE_TOKEN=', '').Trim().Trim('"').Trim("'")
        }
    }
}

if ([string]::IsNullOrWhiteSpace($env:DEEPSEEK_API_KEY)) {
    throw "Falta DEEPSEEK_API_KEY."
}

if ($env:BAHIA_BRIDGE_TOKEN.Length -lt 32) {
    throw "El token del puente de Bahia es invalido o esta vacio."
}

$agentArgs = @("run_agent.py")

if ($Check) {
    $agentArgs += "--check"
}

if ($Once) {
    $agentArgs += "--once"
}

if ($Background) {
    $stdout = Join-Path $agentRoot "agent.log"
    $stderr = Join-Path $agentRoot "agent-error.log"
    $process = Start-Process -FilePath $python -ArgumentList $agentArgs -WorkingDirectory $agentRoot -WindowStyle Hidden -RedirectStandardOutput $stdout -RedirectStandardError $stderr -PassThru

    Set-Content -LiteralPath (Join-Path $agentRoot "agent.pid") -Value $process.Id
    Write-Output "Agente Bahia iniciado en segundo plano. PID=$($process.Id)"
    Write-Output "Log: $stdout"
    exit 0
}

Push-Location $agentRoot

try {
    & $python @agentArgs
    exit $LASTEXITCODE
}
finally {
    Pop-Location
}
