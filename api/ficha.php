<?php

require_once __DIR__ . '/../app/bootstrap.php';

use App\Repositories\MatriculaRepository;
use App\Support\FichaPdf;

$expected = (string) ($_ENV['BOT_API_TOKEN'] ?? getenv('BOT_API_TOKEN') ?? '');
$provided = (string) ($_GET['token'] ?? $_SERVER['HTTP_X_API_TOKEN'] ?? '');

if ($expected === '' || !hash_equals($expected, $provided)) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No autorizado';
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$repo = new MatriculaRepository(db());
$matricula = $repo->find($id);

if (!$matricula) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Matrícula no encontrada.';
    exit;
}

$pdf = (new FichaPdf())->render($matricula, $repo->payments($id));

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Ficha-Matricula-MAT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT) . '.pdf"');
echo $pdf;
exit;
