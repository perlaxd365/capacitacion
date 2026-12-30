<?php

namespace App\WhatsApp;

use App\Support\Env;
use RuntimeException;

final class WhatsAppClient
{
    public function sendText(string $to, string $body): array
    {
        $body = trim($body);

        if ($body === '') {
            throw new RuntimeException('No se puede enviar un mensaje vacío.');
        }

        if (mb_strlen($body) > 4096) {
            $body = mb_substr($body, 0, 4096);
        }

        return $this->request([
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => preg_replace('/[^0-9]/', '', $to) ?: '',
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $body,
            ],
        ]);
    }

    public function markRead(string $waMessageId): void
    {
        if ($waMessageId === '') {
            return;
        }

        $this->request([
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $waMessageId,
        ]);
    }

    private function request(array $payload): array
    {
        $phoneNumberId = Env::string('WHATSAPP_PHONE_NUMBER_ID');
        $accessToken = Env::string('WHATSAPP_ACCESS_TOKEN');
        $version = Env::string('WHATSAPP_GRAPH_VERSION', 'v25.0');

        if ($phoneNumberId === '' || $accessToken === '') {
            throw new RuntimeException('WhatsApp no está configurado.');
        }

        $url = 'https://graph.facebook.com/'.trim($version, '/').'/'.$phoneNumberId.'/messages';
        $curl = curl_init($url);

        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$accessToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('No se pudo conectar con WhatsApp.');
        }

        $data = json_decode($response, true);

        if ($status < 200 || $status >= 300) {
            $message = is_array($data) ? ($data['error']['message'] ?? 'Error de WhatsApp.') : 'Error de WhatsApp.';
            throw new RuntimeException($message.' HTTP '.$status);
        }

        return is_array($data) ? $data : [];
    }
}
