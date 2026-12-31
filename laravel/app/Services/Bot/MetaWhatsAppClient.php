<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MetaWhatsAppClient
{
    private function baseUrl(): string
    {
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');

        return "https://graph.facebook.com/{$version}";
    }

    public function isConfigured(): bool
    {
        return (bool) config('bot.whatsapp.enabled', false)
            && (string) config('bot.whatsapp.phone_number_id', '') !== ''
            && (string) config('bot.whatsapp.access_token', '') !== '';
    }

    public function markAsRead(string $messageId): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $phoneNumberId = (string) config('bot.whatsapp.phone_number_id');
        $token = (string) config('bot.whatsapp.access_token');

        try {
            $resp = Http::timeout(8)
                ->withToken($token)
                ->post($this->baseUrl()."/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'status' => 'read',
                    'message_id' => $messageId,
                ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::debug('WhatsApp markAsRead failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send an HTTPS image (e.g., live book cover confirmation) with optional caption.
     */
    public function sendImage(string $toPhone, string $imageUrl, ?string $caption = null): bool
    {
        if (! $this->isConfigured() || ! str_starts_with($imageUrl, 'https://')) {
            return false;
        }

        $phoneNumberId = (string) config('bot.whatsapp.phone_number_id');
        $token = (string) config('bot.whatsapp.access_token');

        $imagePayload = ['link' => $imageUrl];
        if ($caption !== null && trim($caption) !== '') {
            $imagePayload['caption'] = mb_substr(trim($caption), 0, 1024);
        }

        try {
            $resp = Http::timeout(12)
                ->withToken($token)
                ->post($this->baseUrl()."/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $toPhone,
                    'type' => 'image',
                    'image' => $imagePayload,
                ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('WhatsApp sendImage exception', ['to' => $toPhone, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function sendText(string $toPhone, string $text): bool
    {
        if (! $this->isConfigured()) {
            Log::info('WhatsApp sendText skipped (not enabled/configured)', [
                'to' => $toPhone,
                'preview' => mb_substr($text, 0, 100),
            ]);

            return false;
        }

        $phoneNumberId = (string) config('bot.whatsapp.phone_number_id');
        $token = (string) config('bot.whatsapp.access_token');
        $chunks = app(MetaMessengerClient::class)->splitText($text, 3900);
        $allOk = true;

        foreach ($chunks as $chunk) {
            try {
                $resp = Http::timeout(12)
                    ->withToken($token)
                    ->post($this->baseUrl()."/{$phoneNumberId}/messages", [
                        'messaging_product' => 'whatsapp',
                        'recipient_type' => 'individual',
                        'to' => $toPhone,
                        'type' => 'text',
                        'text' => [
                            'preview_url' => true,
                            'body' => $chunk,
                        ],
                    ]);

                if (! $resp->successful()) {
                    $allOk = false;
                    Log::warning('WhatsApp sendText API error', [
                        'to' => $toPhone,
                        'status' => $resp->status(),
                        'body' => mb_substr($resp->body(), 0, 500),
                    ]);
                }
            } catch (Throwable $e) {
                $allOk = false;
                Log::warning('WhatsApp sendText exception', ['to' => $toPhone, 'error' => $e->getMessage()]);
            }
        }

        return $allOk;
    }

    /**
     * Send an approved WhatsApp Cloud API utility template (e.g. OTP, order_confirmed).
     *
     * @param  list<string>  $bodyParameters
     */
    public function sendTemplate(string $toPhone, string $templateName, string $languageCode = 'bn', array $bodyParameters = []): bool
    {
        if (! $this->isConfigured() || $toPhone === '' || $templateName === '') {
            return false;
        }

        $phoneNumberId = (string) config('bot.whatsapp.phone_number_id');
        $token = (string) config('bot.whatsapp.access_token');

        $template = [
            'name' => $templateName,
            'language' => ['code' => $languageCode],
        ];
        if ($bodyParameters !== []) {
            $template['components'] = [[
                'type' => 'body',
                'parameters' => array_map(
                    fn (string $val): array => ['type' => 'text', 'text' => mb_substr($val, 0, 200)],
                    $bodyParameters
                ),
            ]];
        }

        try {
            $resp = Http::timeout(12)
                ->withToken($token)
                ->post($this->baseUrl()."/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $toPhone,
                    'type' => 'template',
                    'template' => $template,
                ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('WhatsApp sendTemplate failed', ['to' => $toPhone, 'template' => $templateName, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
