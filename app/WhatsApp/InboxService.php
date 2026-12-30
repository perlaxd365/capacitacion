<?php

namespace App\WhatsApp;

use App\Support\Env;
use mysqli;
use RuntimeException;
use Throwable;

final class InboxService
{
    public function __construct(private mysqli $db) {}

    public function ingest(array $payload): int
    {
        $processed = 0;

        foreach (($payload['entry'] ?? []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? '') !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];
                $names = [];

                foreach (($value['contacts'] ?? []) as $contact) {
                    $waId = preg_replace('/[^0-9]/', '', (string) ($contact['wa_id'] ?? '')) ?: '';
                    $names[$waId] = (string) ($contact['profile']['name'] ?? '');
                }

                foreach (($value['messages'] ?? []) as $message) {
                    $from = preg_replace('/[^0-9]/', '', (string) ($message['from'] ?? '')) ?: '';

                    if ($this->storeMessage($message, $names[$from] ?? null)) {
                        $processed++;
                    }
                }

                foreach (($value['statuses'] ?? []) as $status) {
                    $this->updateStatus($status);
                }
            }
        }

        return $processed;
    }

    private function storeMessage(array $message, ?string $name): bool
    {
        $waId = preg_replace('/[^0-9]/', '', (string) ($message['from'] ?? '')) ?: '';
        $waMessageId = trim((string) ($message['id'] ?? ''));

        if ($waId === '' || $waMessageId === '') {
            return false;
        }

        if ($this->messageExists($waMessageId)) {
            return false;
        }

        $type = mb_substr((string) ($message['type'] ?? 'text'), 0, 30);
        $body = $this->extractBody($message, $type);
        $media = $this->extractMedia($message, $type);
        $now = date('Y-m-d H:i:s');
        $windowExpiresAt = date('Y-m-d H:i:s', time() + Env::int('WHATSAPP_SERVICE_WINDOW_HOURS', 24) * 3600);

        $this->db->begin_transaction();

        try {
            [$contactId, $role] = $this->upsertContact($waId, $name, $now);
            $mode = $role === 'admin' ? 'admin' : 'commercial';
            $conversationId = $this->conversationFor($contactId, $mode);

            $raw = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $mediaJson = $media === null ? null : json_encode($media, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $stmt = $this->db->prepare(
                'INSERT INTO wa_messages (wa_conversation_id, wa_message_id, direction, type, body, media, status, raw, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $direction = 'inbound';
            $status = 'received';
            $stmt->bind_param('isssssssss', $conversationId, $waMessageId, $direction, $type, $body, $mediaJson, $status, $raw, $now, $now);
            $stmt->execute();
            $messageRowId = (int) $this->db->insert_id;
            $stmt->close();

            $stmt = $this->db->prepare(
                'UPDATE wa_conversations SET window_expires_at = ?, last_message_at = ?, message_count = message_count + 1, status = CASE WHEN status = ? THEN ? ELSE status END, updated_at = ? WHERE id = ?'
            );
            $closed = 'closed';
            $open = 'open';
            $stmt->bind_param('sssssi', $windowExpiresAt, $now, $closed, $open, $now, $conversationId);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->db->prepare(
                'INSERT INTO wa_agent_runs (wa_message_id, status, created_at, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id'
            );
            $pending = 'pending';
            $stmt->bind_param('isss', $messageRowId, $pending, $now, $now);
            $stmt->execute();
            $stmt->close();

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            $this->db->rollback();

            if ((int) $this->db->errno === 1062) {
                return false;
            }

            throw $exception;
        }
    }

    private function messageExists(string $waMessageId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM wa_messages WHERE wa_message_id = ? LIMIT 1');
        $stmt->bind_param('s', $waMessageId);
        $stmt->execute();

        return (bool) $stmt->get_result()->fetch_assoc();
    }

    private function upsertContact(string $waId, ?string $name, string $now): array
    {
        $admins = array_map(
            static fn (string $number): string => preg_replace('/[^0-9]/', '', $number) ?: '',
            Env::csv('WHATSAPP_ADMIN_NUMBERS')
        );
        $role = in_array($waId, $admins, true) ? 'admin' : 'customer';
        $isAuthorized = $role === 'admin' ? 1 : 0;
        $cleanName = $name === null ? null : mb_substr(trim($name), 0, 160);

        $stmt = $this->db->prepare('SELECT id FROM wa_contacts WHERE wa_id = ? LIMIT 1');
        $stmt->bind_param('s', $waId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $id = (int) $row['id'];
            $stmt = $this->db->prepare(
                'UPDATE wa_contacts SET phone = ?, name = COALESCE(?, name), role = ?, is_authorized = ?, last_message_at = ?, updated_at = ? WHERE id = ?'
            );
            $stmt->bind_param('sssissi', $waId, $cleanName, $role, $isAuthorized, $now, $now, $id);
            $stmt->execute();
            $stmt->close();

            return [$id, $role];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO wa_contacts (wa_id, phone, name, role, is_authorized, last_message_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('ssssisss', $waId, $waId, $cleanName, $role, $isAuthorized, $now, $now, $now);
        $stmt->execute();
        $id = (int) $this->db->insert_id;
        $stmt->close();

        return [$id, $role];
    }

    private function conversationFor(int $contactId, string $mode): int
    {
        $stmt = $this->db->prepare('SELECT id FROM wa_conversations WHERE wa_contact_id = ? AND mode = ? LIMIT 1');
        $stmt->bind_param('is', $contactId, $mode);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            return (int) $row['id'];
        }

        $status = 'open';
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'INSERT INTO wa_conversations (wa_contact_id, mode, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('issss', $contactId, $mode, $status, $now, $now);
        $stmt->execute();
        $id = (int) $this->db->insert_id;
        $stmt->close();

        return $id;
    }

    private function updateStatus(array $status): void
    {
        $messageId = trim((string) ($status['id'] ?? ''));
        $state = strtolower(trim((string) ($status['status'] ?? '')));
        $allowed = ['sent', 'delivered', 'read', 'failed'];

        if ($messageId === '' || ! in_array($state, $allowed, true)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $error = $state === 'failed'
            ? (string) (($status['errors'][0]['title'] ?? $status['errors'][0]['message'] ?? 'Error de entrega'))
            : null;

        $stmt = $this->db->prepare(
            'UPDATE wa_messages SET status = ?, sent_at = CASE WHEN ? = ? THEN COALESCE(sent_at, ?) ELSE sent_at END, delivered_at = CASE WHEN ? = ? THEN COALESCE(delivered_at, ?) ELSE delivered_at END, read_at = CASE WHEN ? = ? THEN COALESCE(read_at, ?) ELSE read_at END, error = COALESCE(?, error), updated_at = ? WHERE wa_message_id = ? AND direction = ?'
        );
        $sent = 'sent';
        $delivered = 'delivered';
        $read = 'read';
        $outbound = 'outbound';
        $stmt->bind_param('ssssssssssssss', $state, $state, $sent, $now, $state, $delivered, $now, $state, $read, $now, $error, $now, $messageId, $outbound);
        $stmt->execute();
        $stmt->close();
    }

    private function extractBody(array $message, string $type): string
    {
        if ($type === 'text') {
            return (string) ($message['text']['body'] ?? '');
        }

        if ($type === 'button') {
            return (string) ($message['button']['text'] ?? '[Botón]');
        }

        if ($type === 'interactive') {
            $interactive = $message['interactive'] ?? [];

            return (string) ($interactive['button_reply']['title'] ?? $interactive['list_reply']['title'] ?? '[Respuesta interactiva]');
        }

        foreach (['image', 'video', 'document', 'audio'] as $mediaType) {
            if ($type === $mediaType) {
                $caption = trim((string) ($message[$mediaType]['caption'] ?? ''));

                return $caption !== '' ? $caption : '[El cliente envió un archivo '.$mediaType.']';
            }
        }

        if ($type === 'location') {
            return '[El cliente compartió una ubicación]';
        }

        return '[El cliente envió un mensaje de tipo '.$type.']';
    }

    private function extractMedia(array $message, string $type): ?array
    {
        if (! in_array($type, ['image', 'video', 'document', 'audio', 'sticker'], true)) {
            return null;
        }

        $media = is_array($message[$type] ?? null) ? $message[$type] : [];
        unset($media['caption']);

        return $media;
    }
}
