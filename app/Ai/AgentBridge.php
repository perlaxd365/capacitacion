<?php

namespace App\Ai;

use App\Support\Env;
use App\WhatsApp\WhatsAppClient;
use InvalidArgumentException;
use mysqli;
use RuntimeException;
use Throwable;

final class AgentBridge
{
    private WhatsAppClient $whatsApp;

    public function __construct(private mysqli $db, ?WhatsAppClient $whatsApp = null)
    {
        $this->whatsApp = $whatsApp ?? new WhatsAppClient();
    }

    public function dispatch(string $action, array $input): array
    {
        return match ($action) {
            'health' => $this->health(),
            'catalog' => $this->catalog(),
            'heartbeat' => $this->heartbeat($input),
            'claim' => $this->claim($input),
            'reply' => $this->reply($input),
            'mark_read' => $this->markRead($input),
            'complete' => $this->complete($input),
            'fail' => $this->fail($input),
            default => throw new InvalidArgumentException('Acción desconocida.'),
        };
    }

    private function health(): array
    {
        $counts = ['pending' => 0, 'processing' => 0, 'done' => 0, 'failed' => 0];
        $result = $this->db->query('SELECT status, COUNT(*) AS total FROM wa_agent_runs GROUP BY status');

        while ($row = $result->fetch_assoc()) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        $lastSeen = $this->db->query('SELECT MAX(last_seen_at) AS last_seen FROM wa_agent_heartbeats')->fetch_assoc()['last_seen'] ?? null;

        return [
            'ok' => true,
            'service' => 'capacitaciones-bahia-ai-bridge',
            'runs' => $counts,
            'last_agent_seen_at' => $lastSeen,
            'courses' => count(CourseCatalog::all()),
        ];
    }

    private function catalog(): array
    {
        return [
            'ok' => true,
            'catalog' => CourseCatalog::context(),
        ];
    }

    private function heartbeat(array $input): array
    {
        $agentId = $this->agentId($input);
        $now = $this->now();
        $metadata = json_encode(['service' => 'bahia-agent', 'version' => '1.0.0']);

        $stmt = $this->db->prepare(
            'INSERT INTO wa_agent_heartbeats (agent_id, last_seen_at, metadata) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_seen_at = VALUES(last_seen_at), metadata = VALUES(metadata)'
        );
        $stmt->bind_param('sss', $agentId, $now, $metadata);
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'last_seen_at' => $now];
    }

    private function claim(array $input): array
    {
        $agentId = $this->agentId($input);
        $limit = min(max((int) ($input['limit'] ?? 5), 1), 20);
        $leaseSeconds = max(Env::int('AI_AGENT_LEASE_SECONDS', 180), 30);
        $now = $this->now();
        $leaseUntil = date('Y-m-d H:i:s', time() + $leaseSeconds);

        $this->db->begin_transaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT id FROM wa_agent_runs WHERE (status = 'pending' OR (status = 'processing' AND lease_until IS NOT NULL AND lease_until < ?)) ORDER BY id LIMIT ? FOR UPDATE"
            );
            $stmt->bind_param('si', $now, $limit);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $ids = [];

            if ($rows !== []) {
                $processing = 'processing';
                $update = $this->db->prepare(
                    "UPDATE wa_agent_runs SET status = ?, lease_owner = ?, lease_until = ?, attempts = attempts + 1, started_at = COALESCE(started_at, ?), error = NULL, updated_at = ? WHERE id = ?"
                );

                foreach ($rows as $row) {
                    $id = (int) $row['id'];
                    $update->bind_param('sssssi', $processing, $agentId, $leaseUntil, $now, $now, $id);
                    $update->execute();
                    $ids[] = $id;
                }

                $update->close();
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }

        $items = [];

        foreach ($ids as $id) {
            $item = $this->buildItem($id);

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return ['ok' => true, 'count' => count($items), 'items' => $items];
    }

    private function buildItem(int $runId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id AS run_id, r.attempts, m.id AS message_id, m.wa_message_id, m.type, m.body, m.created_at AS received_at, c.id AS conversation_id, c.mode, c.status AS conversation_status, c.window_expires_at, ct.role AS contact_role
             FROM wa_agent_runs r
             JOIN wa_messages m ON m.id = r.wa_message_id
             JOIN wa_conversations c ON c.id = m.wa_conversation_id
             JOIN wa_contacts ct ON ct.id = c.wa_contact_id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $runId);
        $stmt->execute();
        $item = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (! $item) {
            return null;
        }

        $historyStmt = $this->db->prepare(
            'SELECT id, direction, type, body, status, created_at FROM wa_messages WHERE wa_conversation_id = ? ORDER BY id DESC LIMIT 20'
        );
        $conversationId = (int) $item['conversation_id'];
        $historyStmt->bind_param('i', $conversationId);
        $historyStmt->execute();
        $history = array_reverse($historyStmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $historyStmt->close();

        return [
            'run_id' => (int) $item['run_id'],
            'attempts' => (int) $item['attempts'],
            'message' => [
                'id' => (int) $item['message_id'],
                'wa_message_id' => $item['wa_message_id'],
                'type' => $item['type'],
                'body' => (string) ($item['body'] ?? ''),
                'received_at' => $item['received_at'],
            ],
            'contact' => [
                'role' => $item['contact_role'],
                'is_admin' => $item['contact_role'] === 'admin',
            ],
            'conversation' => [
                'id' => $conversationId,
                'mode' => $item['mode'],
                'status' => $item['conversation_status'],
                'window_expires_at' => $item['window_expires_at'],
            ],
            'history' => array_map(static fn (array $message): array => [
                'id' => (int) $message['id'],
                'direction' => $message['direction'],
                'type' => $message['type'],
                'body' => (string) ($message['body'] ?? ''),
                'status' => $message['status'],
                'at' => $message['created_at'],
            ], $history),
        ];
    }

    private function reply(array $input): array
    {
        $agentId = $this->agentId($input);
        $runId = (int) ($input['run_id'] ?? 0);
        $body = trim((string) ($input['body'] ?? ''));

        if ($runId < 1 || $body === '') {
            throw new InvalidArgumentException('run_id y body son obligatorios.');
        }

        if (mb_strlen($body) > 4096) {
            $body = mb_substr($body, 0, 4096);
        }

        $stmt = $this->db->prepare(
            'SELECT r.id, r.status, r.lease_owner, r.lease_until, r.outbound_message_id, m.wa_message_id AS inbound_wa_message_id, c.id AS conversation_id, ct.wa_id AS recipient
             FROM wa_agent_runs r
             JOIN wa_messages m ON m.id = r.wa_message_id
             JOIN wa_conversations c ON c.id = m.wa_conversation_id
             JOIN wa_contacts ct ON ct.id = c.wa_contact_id
             WHERE r.id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $runId);
        $stmt->execute();
        $run = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (! $run || $run['status'] !== 'processing' || $run['lease_owner'] !== $agentId) {
            throw new RuntimeException('El trabajo no pertenece al agente o ya venció.', 409);
        }

        if ((string) ($run['lease_until'] ?? '') < $this->now()) {
            throw new RuntimeException('El lease del trabajo venció.', 409);
        }

        if (! empty($run['outbound_message_id'])) {
            return ['ok' => true, 'outbound_message_id' => (int) $run['outbound_message_id'], 'duplicate' => true];
        }

        $recipient = (string) $run['recipient'];

        try {
            $sent = $this->whatsApp->sendText($recipient, $body);
        } catch (Throwable $exception) {
            throw new RuntimeException('WhatsApp no pudo enviar la respuesta: '.$exception->getMessage(), 502);
        }

        $waMessageId = $sent['messages'][0]['id'] ?? null;
        $now = $this->now();
        $raw = json_encode($sent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->db->begin_transaction();

        try {
            $conversationId = (int) $run['conversation_id'];
            $direction = 'outbound';
            $type = 'text';
            $status = 'sent';

            $stmt = $this->db->prepare(
                'INSERT INTO wa_messages (wa_conversation_id, wa_message_id, direction, type, body, status, raw, sent_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('isssssssss', $conversationId, $waMessageId, $direction, $type, $body, $status, $raw, $now, $now, $now);
            $stmt->execute();
            $outboundId = (int) $this->db->insert_id;
            $stmt->close();

            $stmt = $this->db->prepare(
                'UPDATE wa_conversations SET last_message_at = ?, message_count = message_count + 1, updated_at = ? WHERE id = ?'
            );
            $stmt->bind_param('ssi', $now, $now, $conversationId);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->db->prepare('UPDATE wa_agent_runs SET outbound_message_id = ?, updated_at = ? WHERE id = ?');
            $stmt->bind_param('isi', $outboundId, $now, $runId);
            $stmt->execute();
            $stmt->close();

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollback();
            throw $exception;
        }

        return ['ok' => true, 'outbound_message_id' => $outboundId, 'wa_message_id' => $waMessageId];
    }

    private function markRead(array $input): array
    {
        $messageId = (int) ($input['message_id'] ?? 0);

        if ($messageId < 1) {
            throw new InvalidArgumentException('message_id es obligatorio.');
        }

        $stmt = $this->db->prepare("SELECT wa_message_id FROM wa_messages WHERE id = ? AND direction = 'inbound' LIMIT 1");
        $stmt->bind_param('i', $messageId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (! $row) {
            return ['ok' => false, 'error' => 'Mensaje no encontrado.'];
        }

        try {
            $this->whatsApp->markRead((string) $row['wa_message_id']);
        } catch (Throwable $exception) {
            return ['ok' => false, 'error' => $exception->getMessage()];
        }

        return ['ok' => true];
    }

    private function complete(array $input): array
    {
        $agentId = $this->agentId($input);
        $runId = (int) ($input['run_id'] ?? 0);

        if ($runId < 1) {
            throw new InvalidArgumentException('run_id es obligatorio.');
        }

        $now = $this->now();
        $provider = mb_substr(trim((string) ($input['provider'] ?? '')), 0, 30);
        $model = mb_substr(trim((string) ($input['model'] ?? '')), 0, 120);
        $tokensIn = max((int) ($input['tokens_in'] ?? 0), 0);
        $tokensOut = max((int) ($input['tokens_out'] ?? 0), 0);
        $cost = max((float) ($input['cost'] ?? 0), 0.0);
        $latency = max((int) ($input['latency_ms'] ?? 0), 0);
        $done = 'done';

        $stmt = $this->db->prepare(
            "UPDATE wa_agent_runs SET status = ?, provider = ?, model = ?, tokens_in = ?, tokens_out = ?, cost = ?, latency_ms = ?, finished_at = ?, lease_owner = NULL, lease_until = NULL, error = NULL, updated_at = ? WHERE id = ? AND lease_owner = ? AND status = 'processing'"
        );
        $stmt->bind_param('sssiidissis', $done, $provider, $model, $tokensIn, $tokensOut, $cost, $latency, $now, $now, $runId, $agentId);
        $stmt->execute();
        $updated = $stmt->affected_rows;
        $stmt->close();

        return ['ok' => $updated === 1];
    }

    private function fail(array $input): array
    {
        $agentId = $this->agentId($input);
        $runId = (int) ($input['run_id'] ?? 0);
        $retryable = (bool) ($input['retryable'] ?? true);
        $error = mb_substr(trim((string) ($input['error'] ?? 'Error desconocido.')), 0, 2000);

        if ($runId < 1) {
            throw new InvalidArgumentException('run_id es obligatorio.');
        }

        $stmt = $this->db->prepare('SELECT attempts FROM wa_agent_runs WHERE id = ? AND lease_owner = ? AND status = ? LIMIT 1');
        $processing = 'processing';
        $stmt->bind_param('iss', $runId, $agentId, $processing);
        $stmt->execute();
        $run = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (! $run) {
            return ['ok' => false];
        }

        $maxAttempts = max(Env::int('AI_AGENT_MAX_ATTEMPTS', 3), 1);
        $shouldRetry = $retryable && (int) $run['attempts'] < $maxAttempts;
        $status = $shouldRetry ? 'pending' : 'failed';
        $now = $this->now();
        $finished = $shouldRetry ? null : $now;

        $stmt = $this->db->prepare(
            'UPDATE wa_agent_runs SET status = ?, error = ?, finished_at = ?, lease_owner = NULL, lease_until = NULL, updated_at = ? WHERE id = ? AND lease_owner = ?'
        );
        $stmt->bind_param('ssssis', $status, $error, $finished, $now, $runId, $agentId);
        $stmt->execute();
        $stmt->close();

        return ['ok' => true, 'retry' => $shouldRetry];
    }

    private function agentId(array $input): string
    {
        $agentId = trim((string) ($input['agent_id'] ?? ''));

        if ($agentId === '' || mb_strlen($agentId) > 120) {
            throw new InvalidArgumentException('agent_id es obligatorio.');
        }

        return $agentId;
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
