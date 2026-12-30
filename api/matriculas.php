<?php

require_once __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$expected = (string) ($_ENV['BOT_API_TOKEN'] ?? getenv('BOT_API_TOKEN') ?? '');
$provided = (string) ($_SERVER['HTTP_X_API_TOKEN'] ?? '');

if ($expected === '' || !hash_equals($expected, $provided)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$required = ['nombre', 'apellido', 'dni', 'telefono', 'curso'];
foreach ($required as $field) {
    if (trim((string) ($input[$field] ?? '')) === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Falta el campo: ' . $field], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$nombre = trim((string) $input['nombre']);
$apellido = trim((string) $input['apellido']);
$dni = trim((string) $input['dni']);
$telefono = trim((string) $input['telefono']);
$correo = trim((string) ($input['correo'] ?? ''));
$curso = trim((string) $input['curso']);
$precio = isset($input['precio_total']) ? (float) $input['precio_total'] : 0.0;
$fecha = date('Y-m-d H:i:s');

$stmt = db()->prepare('INSERT INTO matriculas (nombre, apellido, dni, telefono, correo, curso, fecha, precio_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('sssssssd', $nombre, $apellido, $dni, $telefono, $correo, $curso, $fecha, $precio);
$stmt->execute();

$id = (int) db()->insert_id;
$codigo = 'MAT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
$ficha = app_url('/api/ficha.php?id=' . $id . '&token=' . rawurlencode($expected));

echo json_encode([
    'ok' => true,
    'id' => $id,
    'codigo' => $codigo,
    'ficha_url' => $ficha,
], JSON_UNESCAPED_UNICODE);
