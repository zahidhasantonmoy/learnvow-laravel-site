<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SSRF-safe media fetcher for Meta Messenger & WhatsApp image and voice/audio attachments.
 * Only downloads from official Meta media hosts, enforces MIME allowlists and size caps.
 */
class BotMediaFetcher
{
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB for images

    public const MAX_AUDIO_BYTES = 10 * 1024 * 1024; // 10 MB for voice messages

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
    public const ALLOWED_AUDIO_MIMES = [
        'audio/mp4',
        'audio/mpeg',
        'audio/mp3',
        'audio/ogg',
        'audio/wav',
        'audio/x-wav',
        'audio/aac',
        'audio/webm',
        'audio/flac',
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
        $kind = strtolower((string) ($attachment['type'] ?? ''));
        if (! in_array($kind, ['image', 'audio'], true)) {
            return null;
        }

        try {
            if ($channel === 'whatsapp' && ! empty($attachment['media_id'])) {
                return $this->fetchWhatsAppMedia((string) $attachment['media_id'], $kind);
            }

            $url = trim((string) ($attachment['url'] ?? ''));
            if ($url === '') {
                return null;
            }

            return $this->downloadSafeMedia($url, [], $kind);
        } catch (Throwable $e) {
            Log::warning('BotMediaFetcher failed', [
                'channel' => $channel,
                'kind' => $kind,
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
    private function fetchWhatsAppMedia(string $mediaId, string $kind): ?array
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

        return $this->downloadSafeMedia($mediaUrl, ['Authorization' => "Bearer {$token}"], $kind);
    }

    /**
     * @param  array<string, string>  $headers
     * @return array{mime_type: string, data: string}|null
     */
    private function downloadSafeMedia(string $url, array $headers, string $kind): ?array
    {
        if (! $this->isAllowedUrl($url)) {
            Log::warning('BotMediaFetcher blocked non-Meta host', ['url' => mb_substr($url, 0, 140)]);

            return null;
        }

        $response = Http::timeout(15)
            ->withHeaders($headers)
            ->withOptions(['allow_redirects' => false])
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();
        $maxBytes = $kind === 'audio' ? self::MAX_AUDIO_BYTES : self::MAX_BYTES;
        if ($body === '' || strlen($body) > $maxBytes) {
            return null;
        }

        $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
        $mime = $this->normalizeMime($mime, $url, $body, $kind);

        $allowed = $kind === 'audio' ? self::ALLOWED_AUDIO_MIMES : self::ALLOWED_MIMES;
        if (! in_array($mime, $allowed, true)) {
            return null;
        }

        return [
            'mime_type' => $mime,
            'data' => base64_encode($body),
        ];
    }

    private function normalizeMime(string $mime, string $url, string $body, string $kind): string
    {
        if ($kind === 'audio') {
            // Facebook Messenger serves voice notes (audioclip-*.mp4) as video/mp4 or audio/x-m4a.
            if (in_array($mime, ['video/mp4', 'audio/x-m4a', 'audio/m4a', 'audio/mp4a-latm'], true)) {
                return 'audio/mp4';
            }
            if ($mime === 'application/ogg') {
                return 'audio/ogg';
            }
            if ($mime === '' || $mime === 'application/octet-stream') {
                $path = strtolower((string) parse_url($url, PHP_URL_PATH));
                if (str_ends_with($path, '.mp4') || str_ends_with($path, '.m4a')) {
                    return 'audio/mp4';
                }
                if (str_ends_with($path, '.ogg') || str_ends_with($path, '.opus')) {
                    return 'audio/ogg';
                }
                if (str_ends_with($path, '.mp3')) {
                    return 'audio/mpeg';
                }
                if (str_ends_with($path, '.wav')) {
                    return 'audio/wav';
                }
            }
            if (! in_array($mime, self::ALLOWED_AUDIO_MIMES, true) && class_exists(\finfo::class)) {
                $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
                if (is_string($detected)) {
                    $detected = strtolower(trim($detected));
                    if (in_array($detected, ['video/mp4', 'audio/x-m4a', 'audio/m4a'], true)) {
                        return 'audio/mp4';
                    }
                    $mime = $detected;
                }
            }

            return $mime;
        }

        if (! in_array($mime, self::ALLOWED_MIMES, true) && class_exists(\finfo::class)) {
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);
            $mime = is_string($detected) ? strtolower(trim($detected)) : $mime;
        }

        return $mime;
    }
}
