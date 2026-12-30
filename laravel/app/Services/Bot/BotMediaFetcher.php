<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SSRF-safe media fetcher for Meta Messenger & WhatsApp image attachments.
 * Only downloads from official Meta media hosts, enforces image MIME allowlist and 5 MB cap.
 */
class BotMediaFetcher
{
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /**
     * @var list<string>
     */
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    /**
     * @var list<string>
     */
    public const ALLOWED_HOST_SUFFIXES = [
        '.fbcdn.net',
        '.fbsbx.com',
        '.facebook.com',
        '.cdninstagram.com',
    ];

    /**
     * @param  array<string, mixed>  $attachment
     * @return array{mime_type: string, data: string}|null
     */
    public function fetchAsInlineData(string $channel, array $attachment): ?array
    {
        if (($attachment['type'] ?? '') !== 'image') {
            return null;
        }

        try {
            if ($channel === 'whatsapp' && ! empty($attachment['media_id'])) {
                return $this->fetchWhatsAppMedia((string) $attachment['media_id']);
            }

            $url = trim((string) ($attachment['url'] ?? ''));
            if ($url === '') {
                return null;
            }

            return $this->downloadSafeImage($url, []);
        } catch (Throwable $e) {
            Log::warning('BotMediaFetcher failed', [
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        foreach (self::ALLOWED_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix) || $host === ltrim($suffix, '.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{mime_type: string, data: string}|null
     */
    private function fetchWhatsAppMedia(string $mediaId): ?array
    {
        $token = (string) config('bot.whatsapp.access_token', '');
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');
        if ($token === '') {
            return null;
        }

        $metaResp = Http::timeout(10)
            ->withToken($token)
            ->get("https://graph.facebook.com/{$version}/{$mediaId}");

        if (! $metaResp->successful()) {
            return null;
        }

        $mediaUrl = (string) ($metaResp->json('url') ?? '');
        if ($mediaUrl === '') {
            return null;
        }

        return $this->downloadSafeImage($mediaUrl, ['Authorization' => "Bearer {$token}"]);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{mime_type: string, data: string}|null
     */
    private function downloadSafeImage(string $url, array $headers): ?array
    {
        if (! $this->isAllowedUrl($url)) {
            Log::warning('BotMediaFetcher blocked non-Meta host', ['url' => mb_substr($url, 0, 140)]);

            return null;
        }

        $response = Http::timeout(12)
            ->withHeaders($headers)
            ->withOptions(['allow_redirects' => false])
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return null;
        }

        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        if (! in_array($mime, self::ALLOWED_MIMES, true) && class_exists(\finfo::class)) {
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $mime = is_string($detected) ? strtolower(trim($detected)) : $mime;
        }

        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            return null;
        }

        return [
            'mime_type' => $mime,
            'data' => base64_encode($body),
        ];
    }
}
