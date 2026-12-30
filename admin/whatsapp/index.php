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
$explicitId = isset($_GET['id']) && (int) $_GET['id'] > 0;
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

function wa_day_label(?string $datetime): string
{
    if (!$datetime) return '';
    $ts = strtotime(str_replace('/', '-', $datetime));
    if (!$ts) return $datetime;
    $day = date('d/m/Y', $ts);
    if ($day === date('d/m/Y')) return 'Hoy';
    if ($day === date('d/m/Y', strtotime('-1 day'))) return 'Ayer';
    return date('d/m/Y', $ts);
}

function avatar_gradient(string $seed): string
{
    $palettes = [
        'linear-gradient(135deg,#0d3b66,#19b5c8)',
        'linear-gradient(135deg,#0f766e,#14b8a6)',
        'linear-gradient(135deg,#4338ca,#6366f1)',
        'linear-gradient(135deg,#9d174d,#ec4899)',
        'linear-gradient(135deg,#92400e,#f59e0b)',
        'linear-gradient(135deg,#1e3a8a,#3b82f6)',
        'linear-gradient(135deg,#065f46,#10b981)',
        'linear-gradient(135deg,#6b21a8,#a855f7)',
    ];
    return $palettes[crc32($seed) % count($palettes)];
}

function preview_text(string $text, int $length = 78): string
{
    $clean = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
    return mb_strimwidth($clean, 0, $length, '…');
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/nav.php';
?>
<style>
    :root{
        --wa-navy:#0d3b66;
        --wa-navy-dark:#082c4e;
        --wa-teal:#19b5c8;
        --wa-green:#16a34a;
        --wa-bg:#f1f5f9;
        --wa-panel:#ffffff;
        --wa-border:#e2e8f0;
        --wa-text:#0f172a;
        --wa-muted:#64748b;
    }
    body{background:radial-gradient(circle at top right, rgba(25,181,200,.12), transparent 32%), var(--wa-bg)}
    .wa-page{max-width:1500px;margin:0 auto}
    .wa-topbar{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;flex-wrap:wrap;margin-bottom:18px}
    .wa-topbar h2{font-size:1.65rem;font-weight:800;color:var(--wa-navy);margin:0 0 4px;letter-spacing:-.02em}
    .wa-topbar p{color:var(--wa-muted);margin:0;font-size:.92rem}
    .wa-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;flex-wrap:wrap}
    .wa-stat{background:var(--wa-panel);border:1px solid var(--wa-border);border-radius:16px;padding:12px 16px;display:flex;align-items:center;gap:12px;box-shadow:0 4px 18px rgba(15,23,42,.05);min-width:150px}
    .wa-stat-icon{width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex:0 0 40px}
    .wa-stat-icon.total{background:rgba(13,59,102,.10);color:var(--wa-navy)}
    .wa-stat-icon.won{background:rgba(22,163,74,.12);color:#15803d}
    .wa-stat-icon.pending{background:rgba(245,158,11,.15);color:#b45309}
    .wa-stat .num{font-size:1.35rem;font-weight:800;color:var(--wa-text);line-height:1.1}
    .wa-stat .lbl{font-size:.76rem;color:var(--wa-muted);font-weight:600}
    .wa-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .wa-tabs{display:flex;gap:6px;flex-wrap:wrap;background:#fff;border:1px solid var(--wa-border);padding:5px;border-radius:14px;box-shadow:0 3px 14px rgba(15,23,42,.04)}
    .wa-tabs a{border-radius:10px;padding:7px 14px;font-size:.82rem;font-weight:700;text-decoration:none;color:var(--wa-muted);transition:.15s}
    .wa-tabs a:hover{background:#f1f5f9;color:var(--wa-text)}
    .wa-tabs a.active{background:var(--wa-navy);color:#fff;box-shadow:0 4px 12px rgba(13,59,102,.25)}
    .wa-search{display:flex;gap:8px;align-items:center;flex:1;justify-content:flex-end;min-width:260px}
    .wa-search .form-control{border-radius:12px;border-color:var(--wa-border);min-width:220px;font-size:.88rem;padding:.55rem .8rem}
    .wa-search .form-control:focus{border-color:var(--wa-teal);box-shadow:0 0 0 3px rgba(25,181,200,.18)}
    .wa-search .btn{border-radius:12px;padding:.55rem .9rem}
    .wa-shell{display:flex;background:var(--wa-panel);border:1px solid var(--wa-border);border-radius:22px;overflow:hidden;box-shadow:0 18px 50px rgba(15,23,42,.10);min-height:74vh;max-height:82vh}
    .wa-side{width:380px;min-width:320px;border-right:1px solid var(--wa-border);display:flex;flex-direction:column;background:#fff}
    .wa-side-head{padding:14px 16px;border-bottom:1px solid var(--wa-border);display:flex;align-items:center;justify-content:space-between;gap:10px;background:linear-gradient(180deg,#fff,#fbfdfe)}
    .wa-side-head strong{color:var(--wa-navy);font-weight:800;letter-spacing:.01em}
    .wa-side-head .badge{background:#eef4f8;color:var(--wa-navy);border-radius:999px;font-weight:700}
    .wa-list{overflow-y:auto;flex:1;scrollbar-width:thin;scrollbar-color:#cbd5e1 transparent}
    .wa-list::-webkit-scrollbar,.wa-chat-body::-webkit-scrollbar{width:7px}
    .wa-list::-webkit-scrollbar-thumb,.wa-chat-body::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:999px}
    .wa-item{display:flex;gap:11px;padding:12px 14px;border-bottom:1px solid #f1f5f9;text-decoration:none;color:inherit;transition:background .15s, transform .15s;position:relative}
    .wa-item:hover{background:#f8fafc}
    .wa-item.active{background:linear-gradient(90deg,rgba(25,181,200,.12),rgba(25,181,200,.03));box-shadow:inset 4px 0 0 var(--wa-teal)}
    .wa-avatar{width:46px;height:46px;border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.95rem;flex:0 0 46px;box-shadow:0 2px 6px rgba(15,23,42,.15)}
    .wa-avatar.big{width:50px;height:50px;font-size:1.05rem;flex:0 0 50px}
    .wa-item-main{min-width:0;flex:1}
    .wa-item-top{display:flex;justify-content:space-between;gap:8px;align-items:baseline}
    .wa-item-name{font-weight:800;font-size:.93rem;color:var(--wa-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .wa-item-time{font-size:.72rem;color:var(--wa-muted);white-space:nowrap;font-weight:600}
    .wa-item-preview{font-size:.8rem;color:var(--wa-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
    .wa-item-preview .out{color:#0f766e;font-weight:600}
    .wa-item-tags{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}
    .tag{display:inline-flex;align-items:center;gap:4px;font-size:.67rem;font-weight:800;padding:3px 8px;border-radius:999px;white-space:nowrap;line-height:1.2}
    .tag-success{background:#dcfce7;color:#166534}
    .tag-info{background:#dbeafe;color:#1d4ed8}
    .tag-warning{background:#fef3c7;color:#92400e}
    .tag-primary{background:#e0f2fe;color:#0369a1}
    .tag-course{background:#f3e8ff;color:#7e22ce}
    .tag-light{background:#f1f5f9;color:#64748b}
    .tag-secondary{background:#e2e8f0;color:#334155}
    .wa-chat{flex:1;display:flex;flex-direction:column;min-width:0;background:#e9edf2;background-image:radial-gradient(rgba(13,59,102,.055) 1px, transparent 1px);background-size:20px 20px}
    .wa-chat-head{padding:12px 18px;background:rgba(255,255,255,.96);border-bottom:1px solid var(--wa-border);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;backdrop-filter:blur(8px)}
    .wa-chat-contact{display:flex;align-items:center;gap:12px;min-width:0}
    .wa-chat-contact-info{min-width:0}
    .wa-chat-name{font-weight:800;color:var(--wa-text);font-size:.98rem;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .wa-chat-name .number{font-weight:500;color:var(--wa-muted);font-size:.82rem}
    .wa-chat-tags{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px}
    .wa-chat-body{flex:1;padding:22px 20px;overflow-y:auto;display:flex;flex-direction:column;gap:2px;scroll-behavior:smooth}
    .wa-date{align-self:center;background:rgba(255,255,255,.88);color:#64748b;font-size:.7rem;font-weight:800;padding:4px 12px;border-radius:999px;margin:10px 0 8px;box-shadow:0 1px 2px rgba(15,23,42,.08);text-transform:uppercase;letter-spacing:.04em}
    .wa-msg{max-width:76%;padding:9px 12px 7px;border-radius:14px;box-shadow:0 1px 2px rgba(15,23,42,.10);position:relative;word-wrap:break-word;font-size:.9rem;line-height:1.45;color:#111827}
    .wa-msg.in{background:#fff;border-top-left-radius:4px;margin-right:auto}
    .wa-msg.out{background:linear-gradient(135deg,#dcf8c6,#d3f4b9);border-top-right-radius:4px;margin-left:auto}
    .wa-msg .body{white-space:pre-wrap}
    .wa-msg-meta{display:flex;justify-content:flex-end;align-items:center;gap:4px;font-size:.66rem;color:#64748b;margin-top:4px}
    .wa-msg.out .wa-msg-meta .tick{color:#0f766e;font-size:.72rem}
    .wa-msg-type{display:inline-flex;align-items:center;gap:5px;font-size:.67rem;font-weight:800;color:var(--wa-navy);background:rgba(13,59,102,.08);padding:2px 7px;border-radius:6px;margin-bottom:5px}
    .wa-empty{padding:48px 24px;text-align:center;color:var(--wa-muted);font-size:.9rem}
    .wa-empty i{display:block;font-size:2.4rem;color:var(--wa-teal);margin-bottom:12px;opacity:.85}
    .wa-empty-chat{flex:1;display:flex;align-items:center;justify-content:center}
    .wa-back{display:none;width:38px;height:38px;border-radius:50%;align-items:center;justify-content:center;background:#f1f5f9;color:var(--wa-navy);text-decoration:none;flex:0 0 38px}
    .wa-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .wa-actions .btn{border-radius:11px;font-weight:700;font-size:.8rem;padding:.45rem .8rem}
    .wa-mobile-search{display:none}
    @media (max-width: 1024px){
        .wa-side{width:330px;min-width:280px}
        .wa-stats{grid-template-columns:repeat(3,minmax(0,1fr))}
    }
    @media (max-width: 860px){
        .wa-page{padding:0 4px}
        .wa-topbar h2{font-size:1.35rem}
        .wa-stats{width:100%;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
        .wa-stat{padding:10px;gap:8px;border-radius:14px;min-width:0}
        .wa-stat-icon{width:34px;height:34px;flex:0 0 34px;border-radius:10px;font-size:.9rem}
        .wa-stat .num{font-size:1.1rem}
        .wa-stat .lbl{font-size:.68rem;line-height:1.15}
        .wa-toolbar{align-items:stretch}
        .wa-tabs{width:100%;overflow-x:auto;flex-wrap:nowrap;justify-content:flex-start}
        .wa-tabs a{white-space:nowrap;flex:0 0 auto}
        .wa-search{width:100%;min-width:0;justify-content:stretch}
        .wa-search .form-control{flex:1;min-width:0}
        .wa-shell{flex-direction:column;max-height:none;min-height:0;border-radius:18px;overflow:visible}
        .wa-side{width:100%;min-width:0;border-right:0;border-bottom:1px solid var(--wa-border);border-radius:18px 18px 0 0;display:none}
        .wa-chat{min-height:72vh;border-radius:18px 18px 0 0;display:flex}
        .wa-shell.show-chat .wa-side{display:none}
        .wa-shell.show-chat .wa-chat{display:flex}
        .wa-shell:not(.show-chat) .wa-side{display:flex}
        .wa-shell:not(.show-chat) .wa-chat{display:none}
        .wa-back{display:inline-flex}
        .wa-chat-head{padding:10px 12px;position:sticky;top:0;z-index:4;border-radius:18px 18px 0 0}
        .wa-chat-body{padding:16px 12px;max-height:60vh}
        .wa-msg{max-width:88%;font-size:.88rem}
        .wa-actions{width:100%;justify-content:flex-start;margin-top:6px}
        .wa-chat-name{font-size:.92rem}
        .wa-chat-head .wa-avatar.big{width:42px;height:42px;flex:0 0 42px;font-size:.95rem}
    }
    @media (max-width: 520px){
        .wa-stats{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
        .wa-stat{padding:8px;gap:6px}
        .wa-stat-icon{display:none}
        .wa-stat .lbl{font-size:.62rem}
        .wa-stat .num{font-size:1rem}
        .wa-actions .btn{font-size:.76rem;padding:.42rem .65rem}
    }
</style>

<main class="container-fluid px-4 pb-5">
    <div class="wa-page">
        <div class="wa-topbar">
            <div>
                <h2><i class="fa-brands fa-whatsapp text-success me-2"></i>WhatsApp · Conversaciones</h2>
                <p>Mensajes del bot de Capacitaciones Médicas Bahía, clientes convertidos y etiquetas automáticas.</p>
            </div>
            <div class="wa-stats">
                <div class="wa-stat">
                    <div class="wa-stat-icon total"><i class="fa-regular fa-comments"></i></div>
                    <div><div class="num"><?= (int) ($stats['conversaciones'] ?? 0) ?></div><div class="lbl">Conversaciones</div></div>
                </div>
                <div class="wa-stat">
                    <div class="wa-stat-icon won"><i class="fa-solid fa-trophy"></i></div>
                    <div><div class="num"><?= (int) ($stats['convertidos'] ?? 0) ?></div><div class="lbl">Convertidos en venta</div></div>
                </div>
                <div class="wa-stat">
                    <div class="wa-stat-icon pending"><i class="fa-regular fa-clock"></i></div>
                    <div><div class="num"><?= (int) ($stats['no_convertidos'] ?? 0) ?></div><div class="lbl">Sin matrícula</div></div>
                </div>
            </div>
        </div>

        <?php if ($listError): ?>
            <div class="alert alert-danger border-0 rounded-4 shadow-sm"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($listError) ?></div>
        <?php endif; ?>

        <div class="wa-toolbar">
            <div class="wa-tabs">
                <?php
                $tabs = ['todos' => 'Todos', 'convertidos' => 'Convertidos', 'no_convertidos' => 'No convertidos', 'interesados' => 'Interesados'];
                foreach ($tabs as $key => $label):
                    $params = array_filter(['q' => $q, 'estado' => $key === 'todos' ? '' : $key], fn ($v) => $v !== '');
                ?>
                    <a class="<?= $estado === $key || ($estado === 'todos' && $key === 'todos') || ($estado === '' && $key === 'todos') ? 'active' : '' ?>" href="?<?= http_build_query($params) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
            <form class="wa-search" method="get">
                <input type="hidden" name="estado" value="<?= e($estado) ?>">
                <input type="hidden" name="id" value="<?= (int) $selectedId ?>">
                <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar nombre, número, curso o código…">
                <button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                <?php if ($q !== ''): ?>
                    <a class="btn btn-outline-secondary" href="?estado=<?= e($estado) ?>&id=<?= (int) $selectedId ?>"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="wa-shell <?= $explicitId ? 'show-chat' : '' ?>">
            <aside class="wa-side">
                <div class="wa-side-head">
                    <strong><i class="fa-brands fa-whatsapp text-success me-2"></i>Chats</strong>
                    <span class="badge"><?= count($conversations) ?></span>
                </div>
                <div class="wa-list">
                    <?php if (empty($conversations)): ?>
                        <div class="wa-empty">
                            <i class="fa-regular fa-comments"></i>
                            No hay conversaciones todavía.
                        </div>
                    <?php endif; ?>
                    <?php foreach ($conversations as $c): ?>
                        <a class="wa-item <?= (int) $c['id'] === (int) $selectedId ? 'active' : '' ?>" href="?<?= http_build_query(array_filter(['id' => $c['id'], 'q' => $q, 'estado' => $estado], fn ($v) => $v !== '' && $v !== 'todos')) ?>">
                            <div class="wa-avatar" style="background:<?= e(avatar_gradient((string) $c['wa_id'])) ?>"><?= e($c['initials'] ?? '?') ?></div>
                            <div class="wa-item-main">
                                <div class="wa-item-top">
                                    <span class="wa-item-name"><?= e($c['display_name']) ?></span>
                                    <span class="wa-item-time"><?= e(wa_time($c['last_message_at'] ?? $c['last_inbound_at'] ?? '')) ?></span>
                                </div>
                                <div class="wa-item-preview">
                                    <?php if (($c['last_message_direction'] ?? '') === 'outbound'): ?><span class="out">Bot:</span> <?php endif; ?>
                                    <?= e(preview_text((string) ($c['last_message'] ?? 'Sin mensajes'))) ?>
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
            </aside>

            <section class="wa-chat">
                <?php if (!$selected): ?>
                    <div class="wa-empty wa-empty-chat">
                        <div>
                            <i class="fa-brands fa-whatsapp"></i>
                            Selecciona una conversación para ver los mensajes.
                        </div>
                    </div>
                <?php else: ?>
                    <header class="wa-chat-head">
                        <div class="wa-chat-contact">
                            <a class="wa-back" href="?<?= http_build_query(array_filter(['q' => $q, 'estado' => $estado], fn ($v) => $v !== '' && $v !== 'todos')) ?>" aria-label="Volver a chats">
                                <i class="fa-solid fa-arrow-left"></i>
                            </a>
                            <div class="wa-avatar big" style="background:<?= e(avatar_gradient((string) $selected['wa_id'])) ?>"><?= e($selected['initials'] ?? '?') ?></div>
                            <div class="wa-chat-contact-info">
                                <div class="wa-chat-name">
                                    <?= e($selected['display_name']) ?>
                                    <span class="number">+<?= e($selected['wa_id']) ?></span>
                                </div>
                                <div class="wa-chat-tags">
                                    <?php foreach ($selected['tags'] ?? [] as $tag): ?>
                                        <span class="tag <?= e(tag_class((string) ($tag['variant'] ?? 'secondary'))) ?>"><?= e($tag['label']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <div class="wa-actions">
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
                    </header>
                    <div class="wa-chat-body" id="waChatBody">
                        <?php if (empty($messages)): ?>
                            <div class="wa-empty">Sin mensajes registrados.</div>
                        <?php endif; ?>
                        <?php $lastDay = null; ?>
                        <?php foreach ($messages as $m): ?>
                            <?php
                            $isOut = ($m['direction'] ?? '') === 'outbound';
                            $day = wa_day_label((string) ($m['created_at'] ?? ''));
                            ?>
                            <?php if ($day !== $lastDay): ?>
                                <?php $lastDay = $day; ?>
                                <div class="wa-date"><?= e($day) ?></div>
                            <?php endif; ?>
                            <div class="wa-msg <?= $isOut ? 'out' : 'in' ?>">
                                <?php if (!in_array($m['type'] ?? 'text', ['text', 'interactive'], true)): ?>
                                    <span class="wa-msg-type"><i class="fa-solid fa-paperclip"></i><?= e(strtoupper((string) $m['type'])) ?></span>
                                <?php endif; ?>
                                <div class="body"><?= e((string) ($m['body'] ?? '')) ?></div>
                                <div class="wa-msg-meta">
                                    <?= e(wa_time((string) ($m['created_at'] ?? ''))) ?>
                                    <?php if ($isOut): ?>
                                        <?php $st = (string) ($m['status'] ?? 'sent'); ?>
                                        <span class="tick" title="<?= e($st) ?>">
                                            <?php if (in_array($st, ['read', 'delivered'], true)): ?>
                                                <i class="fa-solid fa-check-double"></i>
                                            <?php else: ?>
                                                <i class="fa-solid fa-check"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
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
