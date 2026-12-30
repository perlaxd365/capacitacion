<?php
require_once __DIR__ . '/../../admin_auth.php';

$pageTitle = 'WhatsApp';
$apiBase = rtrim((string) ($_ENV['BAHIA_PANEL_URL'] ?? 'https://brevare.com/api/bahia'), '/');
$apiToken = (string) ($_ENV['BAHIA_PANEL_TOKEN'] ?? '');

function bahia_api_get(string $path, array $params = []): array
{
    global $apiBase, $apiToken;

    $url = $apiBase . '/' . ltrim($path, '/');
    if ($params !== []) {
        $url .= '?' . http_build_query($params);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Panel-Token: ' . $apiToken],
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => 'No se pudo conectar con el servidor de WhatsApp: ' . $err];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Respuesta inválida del servidor (HTTP ' . $code . ')'];
    }

    if ($code >= 400 || empty($data['ok'])) {
        $data['ok'] = false;
        $data['error'] = $data['error'] ?? ('Error HTTP ' . $code);
    }

    return $data;
}

function bahia_api_post(string $path, array $payload = []): array
{
    global $apiBase, $apiToken;

    $ch = curl_init($apiBase . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'X-Panel-Token: ' . $apiToken],
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Respuesta inválida del servidor (HTTP ' . $code . ')'];
    }
    if ($code >= 400 || empty($data['ok'])) {
        return ['ok' => false, 'error' => $data['error'] ?? ('Error HTTP ' . $code)];
    }

    return $data;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['accion'] ?? '') === 'handoff') {
    $toggleId = (int) ($_POST['id'] ?? 0);
    $toHandoff = ((string) ($_POST['handoff'] ?? '0')) === '1';
    $result = bahia_api_post('conversations/' . $toggleId . '/handoff', ['handoff' => $toHandoff]);

    if (!empty($result['ok'])) {
        flash('success', 'Actualizado', $toHandoff
            ? 'Conversación pasada a asesor humano. El bot no responderá hasta que la reactives.'
            : 'Bot reactivado para esta conversación.');
    } else {
        flash('error', 'No se pudo actualizar', (string) ($result['error'] ?? 'Intenta nuevamente.'));
    }

    $back = array_filter([
        'id' => $toggleId,
        'q' => trim((string) ($_POST['q'] ?? '')),
        'estado' => (string) ($_POST['estado'] ?? ''),
    ], fn ($v) => $v !== '' && $v !== null);
    redirect('/admin/whatsapp/index.php?' . http_build_query($back));
}

$q = trim((string) ($_GET['q'] ?? ''));
$estado = (string) ($_GET['estado'] ?? 'todos');
$selectedId = (int) ($_GET['id'] ?? 0);

$list = bahia_api_get('conversations', array_filter(['q' => $q, 'estado' => $estado], fn ($v) => $v !== '' && $v !== 'todos'));
$conversations = $list['ok'] ? ($list['conversations'] ?? []) : [];
$stats = $list['ok'] ? ($list['stats'] ?? []) : ['conversaciones' => 0, 'convertidos' => 0, 'no_convertidos' => 0];
$listError = $list['ok'] ? null : ($list['error'] ?? 'Error cargando conversaciones');

if ($selectedId === 0 && !empty($conversations)) {
    $selectedId = (int) $conversations[0]['id'];
}

$detail = $selectedId > 0 ? bahia_api_get('conversations/' . $selectedId) : ['ok' => false];
$selected = $detail['ok'] ? ($detail['conversation'] ?? null) : null;
$messages = $detail['ok'] ? ($detail['messages'] ?? []) : [];

function tag_class(string $variant): string
{
    return match ($variant) {
        'success' => 'tag-success',
        'info' => 'tag-info',
        'warning' => 'tag-warning',
        'primary' => 'tag-primary',
        'course' => 'tag-course',
        'light' => 'tag-light',
        default => 'tag-secondary',
    };
}

function wa_time(?string $datetime): string
{
    if (!$datetime) return '';
    $ts = strtotime(str_replace('/', '-', $datetime));
    return $ts ? date('H:i', $ts) : $datetime;
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/nav.php';
?>
<style>
    .wa-wrap{display:flex;gap:0;background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 10px 30px rgba(20,55,90,.10);min-height:72vh}
    .wa-side{width:360px;min-width:300px;border-right:1px solid #e6edf5;display:flex;flex-direction:column;background:#fff}
    .wa-side-head{padding:14px 16px;border-bottom:1px solid #eef2f7}
    .wa-chat{flex:1;display:flex;flex-direction:column;background:#efeae2;min-width:0}
    .wa-chat-head{padding:12px 18px;background:#fff;border-bottom:1px solid #e6edf5;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
    .wa-chat-body{flex:1;padding:20px 18px;overflow-y:auto;max-height:68vh;background-image:radial-gradient(rgba(13,59,102,.045) 1px, transparent 1px);background-size:18px 18px}
    .wa-list{overflow-y:auto;max-height:64vh}
    .wa-item{display:flex;gap:10px;padding:11px 14px;border-bottom:1px solid #f0f4f8;text-decoration:none;color:inherit;transition:background .12s}
    .wa-item:hover{background:#f5f9fc}
    .wa-item.active{background:#e8f4f8;box-shadow:inset 3px 0 0 #19b5c8}
    .wa-avatar{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,#0d3b66,#19b5c8);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;flex:0 0 44px}
    .wa-avatar.big{width:46px;height:46px;font-size:1rem}
    .wa-item-main{min-width:0;flex:1}
    .wa-item-top{display:flex;justify-content:space-between;gap:8px;align-items:baseline}
    .wa-item-name{font-weight:700;font-size:.92rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .wa-item-time{font-size:.72rem;color:#7b8794;white-space:nowrap}
    .wa-item-preview{font-size:.8rem;color:#667085;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .wa-item-tags{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px}
    .tag{display:inline-flex;align-items:center;font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:999px;white-space:nowrap}
    .tag-success{background:#d1fae5;color:#065f46}
    .tag-info{background:#dbeafe;color:#1d4ed8}
    .tag-warning{background:#fef3c7;color:#92400e}
    .tag-primary{background:#e0f2fe;color:#075985}
    .tag-course{background:#f3e8ff;color:#6b21a8}
    .tag-light{background:#f1f5f9;color:#64748b}
    .tag-secondary{background:#e2e8f0;color:#334155}
    .wa-empty{padding:40px 20px;text-align:center;color:#7b8794}
    .wa-msg{max-width:78%;margin-bottom:10px;padding:8px 12px;border-radius:12px;box-shadow:0 1px 1px rgba(0,0,0,.08);position:relative;word-wrap:break-word;font-size:.9rem;line-height:1.42}
    .wa-msg.in{background:#fff;border-top-left-radius:3px;margin-right:auto}
    .wa-msg.out{background:#dcf8c6;border-top-right-radius:3px;margin-left:auto}
    .wa-msg-meta{display:block;font-size:.66rem;color:#7b8794;text-align:right;margin-top:4px}
    .wa-msg-type{display:inline-block;font-size:.68rem;font-weight:700;color:#0d3b66;background:rgba(13,59,102,.08);padding:1px 6px;border-radius:6px;margin-bottom:4px}
    .wa-stats{display:flex;gap:10px;flex-wrap:wrap}
    .wa-stat{background:#fff;border-radius:14px;padding:10px 14px;box-shadow:0 4px 16px rgba(20,55,90,.06);min-width:130px}
    .wa-stat .num{font-size:1.35rem;font-weight:800;color:#0d3b66;line-height:1.1}
    .wa-stat .lbl{font-size:.76rem;color:#718096}
    .wa-tabs a{border-radius:999px;padding:6px 14px;font-size:.82rem;font-weight:600;text-decoration:none;background:#fff;color:#334155;border:1px solid #e2e8f0}
    .wa-tabs a.active{background:#0d3b66;color:#fff;border-color:#0d3b66}
    @media (max-width:900px){.wa-wrap{flex-direction:column}.wa-side{width:100%;border-right:0;border-bottom:1px solid #e6edf5}.wa-list{max-height:40vh}.wa-chat-body{max-height:none;min-height:50vh}}
</style>

<main class="container-fluid px-4 pb-5">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
        <div>
            <h2 class="fw-bold mb-1">WhatsApp · Conversaciones</h2>
            <p class="text-muted mb-0">Mensajes del bot de Capacitaciones Médicas Bahía, clientes convertidos y etiquetas.</p>
        </div>
        <div class="wa-stats">
            <div class="wa-stat"><div class="num"><?= (int) ($stats['conversaciones'] ?? 0) ?></div><div class="lbl">Conversaciones</div></div>
            <div class="wa-stat"><div class="num text-success"><?= (int) ($stats['convertidos'] ?? 0) ?></div><div class="lbl">Convertidos en venta</div></div>
            <div class="wa-stat"><div class="num text-warning"><?= (int) ($stats['no_convertidos'] ?? 0) ?></div><div class="lbl">Sin matrícula</div></div>
        </div>
    </div>

    <?php if ($listError): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($listError) ?></div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <div class="wa-tabs d-flex gap-2 flex-wrap">
            <?php
            $tabs = ['todos' => 'Todos', 'convertidos' => 'Convertidos', 'no_convertidos' => 'No convertidos', 'interesados' => 'Interesados'];
            foreach ($tabs as $key => $label):
                $params = array_filter(['q' => $q, 'estado' => $key === 'todos' ? '' : $key], fn ($v) => $v !== '');
            ?>
                <a class="<?= $estado === $key || ($estado === 'todos' && $key === 'todos') || ($estado === '' && $key === 'todos') ? 'active' : '' ?>" href="?<?= http_build_query($params) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <form class="d-flex gap-2 ms-auto" method="get">
            <input type="hidden" name="estado" value="<?= e($estado) ?>">
            <input type="hidden" name="id" value="<?= (int) $selectedId ?>">
            <input class="form-control form-control-sm" style="min-width:230px" name="q" value="<?= e($q) ?>" placeholder="Buscar nombre, número, curso o código">
            <button class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
            <?php if ($q !== ''): ?><a class="btn btn-sm btn-outline-secondary" href="?estado=<?= e($estado) ?>&id=<?= (int) $selectedId ?>"><i class="fa-solid fa-xmark"></i></a><?php endif; ?>
        </form>
    </div>

    <div class="wa-wrap">
        <div class="wa-side">
            <div class="wa-side-head d-flex justify-content-between align-items-center">
                <strong><i class="fa-brands fa-whatsapp text-success me-2"></i>Chats</strong>
                <span class="badge bg-light text-dark"><?= count($conversations) ?></span>
            </div>
            <div class="wa-list">
                <?php if (empty($conversations)): ?>
                    <div class="wa-empty">
                        <i class="fa-regular fa-comments fa-2x mb-2 d-block"></i>
                        No hay conversaciones todavía.
                    </div>
                <?php endif; ?>
                <?php foreach ($conversations as $c): ?>
                    <a class="wa-item <?= (int) $c['id'] === (int) $selectedId ? 'active' : '' ?>" href="?<?= http_build_query(array_filter(['id' => $c['id'], 'q' => $q, 'estado' => $estado], fn ($v) => $v !== '' && $v !== 'todos')) ?>">
                        <div class="wa-avatar"><?= e($c['initials'] ?? '?') ?></div>
                        <div class="wa-item-main">
                            <div class="wa-item-top">
                                <span class="wa-item-name"><?= e($c['display_name']) ?></span>
                                <span class="wa-item-time"><?= e(wa_time($c['last_message_at'] ?? $c['last_inbound_at'] ?? '')) ?></span>
                            </div>
                            <div class="wa-item-preview">
                                <?= ($c['last_message_direction'] ?? '') === 'outbound' ? 'Bot: ' : '' ?><?= e(mb_strimwidth(preg_replace('/\s+/u', ' ', (string) ($c['last_message'] ?? 'Sin mensajes')), 0, 70, '…')) ?>
                            </div>
                            <div class="wa-item-tags">
                                <?php foreach (array_slice($c['tags'] ?? [], 0, 3) as $tag): ?>
                                    <span class="tag <?= e(tag_class((string) ($tag['variant'] ?? 'secondary'))) ?>"><?= e($tag['label']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="wa-chat">
            <?php if (!$selected): ?>
                <div class="wa-empty" style="margin:auto">
                    <i class="fa-brands fa-whatsapp fa-3x text-success mb-3 d-block"></i>
                    Selecciona una conversación para ver los mensajes.
                </div>
            <?php else: ?>
                <div class="wa-chat-head">
                    <div class="d-flex align-items-center gap-2">
                        <div class="wa-avatar big"><?= e($selected['initials'] ?? '?') ?></div>
                        <div>
                            <div class="fw-bold"><?= e($selected['display_name']) ?> <span class="text-muted fw-normal small">+<?= e($selected['wa_id']) ?></span></div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php foreach ($selected['tags'] ?? [] as $tag): ?>
                                    <span class="tag <?= e(tag_class((string) ($tag['variant'] ?? 'secondary'))) ?>"><?= e($tag['label']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <?php if (!empty($selected['converted']) && !empty($selected['matricula_id'])): ?>
                            <a class="btn btn-success btn-sm" href="<?= e(app_url('/admin/matriculas/show.php?id=' . (int) $selected['matricula_id'])) ?>">
                                <i class="fa-solid fa-circle-check me-1"></i>Ver matrícula <?= e($selected['matricula_code'] ?? '') ?>
                            </a>
                        <?php endif; ?>
                        <form method="post" class="d-inline m-0">
                            <input type="hidden" name="accion" value="handoff">
                            <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>">
                            <input type="hidden" name="estado" value="<?= e($estado) ?>">
                            <?php if (!empty($selected['handoff'])): ?>
                                <input type="hidden" name="handoff" value="0">
                                <button class="btn btn-success btn-sm"><i class="fa-solid fa-robot me-1"></i>Reactivar bot</button>
                            <?php else: ?>
                                <input type="hidden" name="handoff" value="1">
                                <button class="btn btn-warning btn-sm"><i class="fa-solid fa-user-headset me-1"></i>Pasar a asesor humano</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                <div class="wa-chat-body" id="waChatBody">
                    <?php if (empty($messages)): ?>
                        <div class="wa-empty">Sin mensajes registrados.</div>
                    <?php endif; ?>
                    <?php foreach ($messages as $m): ?>
                        <?php $isOut = ($m['direction'] ?? '') === 'outbound'; ?>
                        <div class="wa-msg <?= $isOut ? 'out' : 'in' ?>">
                            <?php if (!in_array($m['type'] ?? 'text', ['text', 'interactive'], true)): ?>
                                <span class="wa-msg-type"><i class="fa-solid fa-paperclip me-1"></i><?= e(strtoupper((string) $m['type'])) ?></span><br>
                            <?php endif; ?>
                            <?= nl2br(e((string) ($m['body'] ?? ''))) ?>
                            <span class="wa-msg-meta"><?= e($m['created_at'] ?? '') ?><?= $isOut ? ' · Bot' : '' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const body = document.getElementById('waChatBody');
    if (body) body.scrollTop = body.scrollHeight;
});
</script>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
