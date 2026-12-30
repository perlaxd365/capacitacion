<?php

require_once __DIR__ . '/../app/bootstrap.php';

use App\Ai\AgentBridge;
use App\Support\Env;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function authorization_header(): string
{
    if (! empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return (string) $_SERVER['HTTP_AUTHORIZATION'];
    }

    foreach (getallheaders() as $key => $value) {
        if (strcasecmp((string) $key, 'Authorization') === 0) {
            return (string) $value;
        }
    }

    return '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
    exit;
}

$expected = Env::string('AI_AGENT_TOKEN');

if (strlen($expected) < 32) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'AI_AGENT_TOKEN no está configurado.']);
    exit;
}

$authorization = authorization_header();
$provided = str_starts_with($authorization, 'Bearer ') ? substr($authorization, 7) : '';

if ($provided === '' || ! hash_equals($expected, $provided)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado.']);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);

if (! is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido.']);
    exit;
}

$action = trim((string) ($input['action'] ?? ''));

try {
    $response = (new AgentBridge(db()))->dispatch($action, $input);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $exception->getMessage()]);
} catch (RuntimeException $exception) {
    $status = (int) $exception->getCode();
    http_response_code($status >= 400 && $status <= 599 ? $status : 400);
    echo json_encode(['ok' => false, 'error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('[ai-bridge] '.$exception::class.': '.mb_substr($exception->getMessage(), 0, 500));
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno del agente.']);
}
