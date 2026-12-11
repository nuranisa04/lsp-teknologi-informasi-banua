<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WhatsappGateway
{
    /**
     * @return array{message_id: string}
     */
    public function send(string $recipient, string $message, ?string $documentPath = null, ?string $filename = null): array
    {
        $token = config('services.whatsapp.access_token');
        $phoneNumberId = config('services.whatsapp.phone_number_id');
        $version = config('services.whatsapp.graph_api_version');

        if (! filled($token) || ! filled($phoneNumberId) || ! filled($version)) {
            throw new RuntimeException('Konfigurasi WhatsApp Gateway belum lengkap. Isi META_WHATSAPP_ACCESS_TOKEN, META_WHATSAPP_PHONE_NUMBER_ID, dan META_GRAPH_API_VERSION.');
        }

        $baseUrl = "https://graph.facebook.com/{$version}/{$phoneNumberId}";
        $documentId = null;

        if ($documentPath !== null) {
            if (! Storage::disk('local')->exists($documentPath)) {
                throw new RuntimeException('File PDF tidak ditemukan pada penyimpanan aplikasi.');
            }

            $uploadResponse = Http::timeout(30)
                ->withToken($token)
                ->attach(
                    'file',
                    Storage::disk('local')->get($documentPath),
                    $filename ?? basename($documentPath),
                    ['Content-Type' => 'application/pdf']
                )
                ->post("{$baseUrl}/media", [
                    'messaging_product' => 'whatsapp',
                    'type' => 'application/pdf',
                ])
                ->throw();

            $documentId = $uploadResponse->json('id');

            if (! is_string($documentId) || $documentId === '') {
                throw new RuntimeException('WhatsApp Gateway tidak mengembalikan ID dokumen.');
            }
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => $documentId === null ? 'text' : 'document',
        ];

        if ($documentId === null) {
            $payload['text'] = ['preview_url' => false, 'body' => $message];
        } else {
            $payload['document'] = [
                'id' => $documentId,
                'filename' => $filename ?? 'dokumen.pdf',
                'caption' => $message,
            ];
        }

        $response = Http::timeout(30)
            ->withToken($token)
            ->post("{$baseUrl}/messages", $payload)
            ->throw();

        $messageId = $response->json('messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('WhatsApp Gateway tidak mengembalikan ID pesan.');
        }

        return ['message_id' => $messageId];
    }
}
