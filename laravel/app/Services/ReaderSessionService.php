<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ReaderSessionService
{
    public const TTL_SECONDS = 60;

    public function __construct(
        private readonly ReaderService $reader,
        private readonly EntitlementService $entitlements,
    ) {}

    /**
     * @return array{url: string, expires_at: string}
     */
    public function create(
        User $user,
        string $bookSlug,
        string $deviceId,
        ?int $chapter = null,
        ?string $cfi = null,
    ): array {
        $book = $this->reader->findReadableBook($bookSlug, $user);
        $access = $this->entitlements->resolve($user, $book);

        if ($access === EntitlementService::ACCESS_NONE) {
            throw new AuthorizationException('Your account is not permitted to open this book in the reader.');
        }

        if ($chapter !== null) {
            $this->reader->resolveChapter($book, (string) $chapter);
        }

        $token = Str::random(64);
        $expiresAt = now()->addSeconds(self::TTL_SECONDS);

        Cache::put($this->cacheKey($token), [
            'user_id' => $user->id,
            'book_id' => $book->id,
            'book_slug' => $book->slug,
            'device_id' => trim($deviceId),
            'chapter' => $chapter,
            'cfi' => $cfi !== null && trim($cfi) !== '' ? trim($cfi) : null,
        ], $expiresAt);

        $url = URL::temporarySignedRoute('reader.handoff', $expiresAt, ['token' => $token]);

        return [
            'url' => $url,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Consume a one-time handoff payload atomically. Returns null when missing/expired/used.
     *
     * @return array{user_id: int, book_id: int, book_slug: string, device_id: string, chapter: ?int, cfi: ?string}|null
     */
    public function consume(string $token, ?string $requestDeviceId = null): ?array
    {
        if (trim($token) === '') {
            return null;
        }

        $lock = Cache::lock('reader-session-lock:'.$token, 5);

        if (! $lock->get()) {
            return null;
        }

        try {
            $payload = Cache::get($this->cacheKey($token));
            if (! is_array($payload)) {
                return null;
            }

            $headerDeviceId = $requestDeviceId !== null ? trim($requestDeviceId) : '';
            $boundDeviceId = isset($payload['device_id']) ? trim((string) $payload['device_id']) : '';

            if ($headerDeviceId !== '' && $boundDeviceId !== '' && $headerDeviceId !== $boundDeviceId) {
                throw new AuthorizationException('This reader session belongs to a different device.');
            }

            Cache::forget($this->cacheKey($token));

            return $payload;
        } finally {
            $lock->release();
        }
    }

    private function cacheKey(string $token): string
    {
        return 'reader-session:'.$token;
    }
}
