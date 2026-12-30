<?php

require_once __DIR__ . '/../app/bootstrap.php';

use App\Support\Env;
use App\WhatsApp\InboxService;

function header_value(string $name): string
{
    $serverKey = 'HTTP_'.strtoupper(str_replace('-', '_', $name));

    if (! empty($_SERVER[$serverKey])) {
        return (string) $_SERVER[$serverKey];
    }

    foreach (getallheaders() as $key => $value) {
        if (strcasecmp((string) $key, $name) === 0) {
            return (string) $value;
        }
    }

    return '';
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $mode = (string) ($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '');
    $token = (string) ($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '');
    $challenge = (string) ($_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '');
    $expected = Env::string('WHATSAPP_VERIFY_TOKEN');

    if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $challenge;
        exit;
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

$raw = (string) file_get_contents('php://input');
$secret = Env::string('WHATSAPP_APP_SECRET');
$signature = header_value('X-Hub-Signature-256');

if ($secret === '' || $signature === '' || ! hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $signature)) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Firma inválida.']);
    exit;
}

try {
    $payload = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    if (! is_array($payload) || ($payload['object'] ?? null) !== 'whatsapp_business_account') {
        throw new JsonException('El webhook no es un evento de WhatsApp Business.');
    }

    (new InboxService(db()))->ingest($payload);
} catch (Throwable $exception) {
    error_log('[whatsapp-webhook] '.$exception::class.': '.mb_substr($exception->getMessage(), 0, 500));
}

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true]);
