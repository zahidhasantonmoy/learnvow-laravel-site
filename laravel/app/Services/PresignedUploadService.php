<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Generates direct-to-R2 presigned PUT URLs so large EPUB/PDF/audio/cover files
 * NEVER pass through PHP in production. Falls back to signed local PUT in dev/CI.
 * Raw storage paths are never returned to clients.
 */
class PresignedUploadService
{
    public const PRESIGN_TTL_MINUTES = 15;

    /**
     * @var array<string, array{mimes: list<string>, extensions: list<string>, max_bytes: int}>
     */
    public const ASSET_RULES = [
        'epub' => [
            'mimes' => ['application/epub+zip', 'application/octet-stream'],
            'extensions' => ['epub'],
            'max_bytes' => 104_857_600, // 100 MB
        ],
        'pdf' => [
            'mimes' => ['application/pdf'],
            'extensions' => ['pdf'],
            'max_bytes' => 157_286_400, // 150 MB
        ],
        'cover' => [
            'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_bytes' => 10_485_760, // 10 MB
        ],
        'audio' => [
            'mimes' => ['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/ogg', 'audio/aac'],
            'extensions' => ['mp3', 'm4a', 'm4b', 'ogg', 'aac'],
            'max_bytes' => 209_715_200, // 200 MB
        ],
    ];

    /**
     * @param  array{asset_type: string, filename: string, mime_type: string, size_bytes: int, chapter_number?: ?int, chapter_title?: ?string, duration_seconds?: ?int}  $params
     * @return array{upload_url: string, method: string, headers: array<string, string>, upload_token: string, direct_to_r2: bool, expires_at: string}
     */
    public function issuePresignedPut(Author $author, Book $book, array $params): array
    {
        if ($book->author_id !== $author->id) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        $assetType = strtolower(trim((string) ($params['asset_type'] ?? '')));
        if (! isset(self::ASSET_RULES[$assetType])) {
            throw ValidationException::withMessages([
                'asset_type' => __('author.errors.invalid_asset_type'),
            ]);
        }

        $rule = self::ASSET_RULES[$assetType];
        $filename = trim((string) ($params['filename'] ?? ''));
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mime = strtolower(trim((string) ($params['mime_type'] ?? '')));
        $sizeBytes = (int) ($params['size_bytes'] ?? 0);

        if ($ext === '' || ! in_array($ext, $rule['extensions'], true)) {
            throw ValidationException::withMessages([
                'filename' => __('author.errors.invalid_file_extension'),
            ]);
        }

        if (! in_array($mime, $rule['mimes'], true)) {
            throw ValidationException::withMessages([
                'mime_type' => __('author.errors.invalid_mime_type'),
            ]);
        }

        if ($sizeBytes <= 0 || $sizeBytes > $rule['max_bytes']) {
            throw ValidationException::withMessages([
                'size_bytes' => __('author.errors.file_too_large'),
            ]);
        }

        $token = Str::random(40);
        $uuid = (string) Str::uuid();
        $privateKey = sprintf('books/private/book-%d/%s-%s.%s', $book->id, $assetType, $uuid, $ext);
        $expiresAt = now()->addMinutes(self::PRESIGN_TTL_MINUTES);

        Cache::put($this->cacheKey($token), [
            'book_id' => $book->id,
            'author_id' => $author->id,
            'asset_type' => $assetType,
            'storage_key' => $privateKey,
            'original_filename' => basename($filename),
            'mime_type' => $mime,
            'size_bytes' => $sizeBytes,
            'chapter_number' => isset($params['chapter_number']) ? (int) $params['chapter_number'] : null,
            'chapter_title' => isset($params['chapter_title']) ? trim((string) $params['chapter_title']) : null,
            'duration_seconds' => isset($params['duration_seconds']) ? (int) $params['duration_seconds'] : null,
        ], now()->addMinutes(self::PRESIGN_TTL_MINUTES + 5));

        $r2Driver = (string) config('filesystems.disks.r2.driver', 'local');
        if ($r2Driver === 's3') {
            $presigned = Storage::disk('r2')->temporaryUploadUrl($privateKey, $expiresAt, [
                'ContentType' => $mime,
            ]);

            return [
                'upload_url' => (string) $presigned['url'],
                'method' => 'PUT',
                'headers' => array_merge(['Content-Type' => $mime], $presigned['headers'] ?? []),
                'upload_token' => $token,
                'direct_to_r2' => true,
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }

        // Local dev / CI fallback: signed PUT URL mirroring the exact R2 presigned PUT contract
        $localSignedUrl = URL::temporarySignedRoute('api.v1.r2_local.presigned_put', $expiresAt, [
            'token' => $token,
        ]);

        return [
            'upload_url' => $localSignedUrl,
            'method' => 'PUT',
            'headers' => ['Content-Type' => $mime],
            'upload_token' => $token,
            'direct_to_r2' => false,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Store uploaded bytes into the private local `r2` disk when running in dev/CI fallback mode.
     */
    public function receiveLocalFallbackPut(string $token, string $rawBytes): void
    {
        $ticket = Cache::get($this->cacheKey($token));
        if (! is_array($ticket)) {
            throw ValidationException::withMessages([
                'upload_token' => __('author.errors.invalid_upload_token'),
            ]);
        }

        $rule = self::ASSET_RULES[$ticket['asset_type']] ?? null;
        if ($rule === null || strlen($rawBytes) > $rule['max_bytes']) {
            throw ValidationException::withMessages([
                'file' => __('author.errors.file_too_large'),
            ]);
        }

        Storage::disk('r2')->put((string) $ticket['storage_key'], $rawBytes);
    }

    /**
     * Attach a completed presigned R2 object to BookFile / BookChapter / Cover Media.
     *
     * @return array<string, mixed>
     */
    public function confirmUploadedAsset(
        Author $author,
        Book $book,
        string $uploadToken,
        ?string $ip = null,
        ?string $userAgent = null,
    ): array {
        if ($book->author_id !== $author->id) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        $ticket = Cache::get($this->cacheKey($uploadToken));
        if (! is_array($ticket) || (int) $ticket['book_id'] !== $book->id || (int) $ticket['author_id'] !== $author->id) {
            throw ValidationException::withMessages([
                'upload_token' => __('author.errors.invalid_upload_token'),
            ]);
        }

        $assetType = (string) $ticket['asset_type'];
        $key = (string) $ticket['storage_key'];
        $disk = Storage::disk('r2');

        if (! $disk->exists($key)) {
            throw ValidationException::withMessages([
                'upload_token' => __('author.errors.file_not_uploaded'),
            ]);
        }

        $sizeBytes = (int) $disk->size($key);
        $realSha256 = $this->validateMagicBytesAndHash($disk, $key, $assetType);

        if ($realSha256 === null) {
            $disk->delete($key);
            Cache::forget($this->cacheKey($uploadToken));
            throw ValidationException::withMessages([
                'file' => __('author.errors.invalid_file_content'),
            ]);
        }

        $wasPublished = $book->status === 'published';
        $result = ['asset_type' => $assetType, 'confirmed' => true, 'size_bytes' => $sizeBytes];

        if (in_array($assetType, ['epub', 'pdf'], true)) {
            BookFile::query()
                ->where('book_id', $book->id)
                ->where('type', $assetType)
                ->update(['is_active' => false]);

            $file = BookFile::query()->create([
                'book_id' => $book->id,
                'type' => $assetType,
                'disk' => 'r2',
                'storage_path' => $key,
                'original_filename' => (string) $ticket['original_filename'],
                'mime_type' => (string) $ticket['mime_type'],
                'size_bytes' => $sizeBytes,
                'checksum_sha256' => $realSha256,
                'chapter_count' => max(1, $book->chapters()->count()),
                'is_fixed_layout' => $assetType === 'pdf',
                'is_active' => true,
            ]);

            $result['book_file_id'] = $file->id;
            $result['checksum_sha256'] = $realSha256;
        } elseif ($assetType === 'audio') {
            $chapterNum = max(1, (int) ($ticket['chapter_number'] ?: ($book->chapters()->count() + 1)));
            $chapterTitle = $ticket['chapter_title'] ?: "অধ্যায় {$chapterNum}";
            $duration = max(1, (int) ($ticket['duration_seconds'] ?: 300));

            $chapter = BookChapter::query()->updateOrCreate(
                ['book_id' => $book->id, 'chapter_number' => $chapterNum],
                [
                    'title' => $chapterTitle,
                    'title_en' => "Chapter {$chapterNum}",
                    'slug' => 'chapter-'.$chapterNum,
                    'content_disk' => 'r2',
                    'audio_disk' => 'r2',
                    'audio_path' => $key,
                    'audio_duration_seconds' => $duration,
                    'is_sample' => $chapterNum === 1,
                ]
            );

            $newBookType = $book->book_type === 'ebook' ? 'both' : ($book->book_type ?: 'audiobook');
            $book->forceFill([
                'has_audiobook' => true,
                'book_type' => $newBookType,
            ])->save();

            $result['chapter_id'] = $chapter->id;
            $result['chapter_number'] = $chapter->chapter_number;
            $result['audio_duration_seconds'] = $duration;
        } elseif ($assetType === 'cover') {
            if (Storage::disk('r2')->exists($key)) {
                $tmp = tempnam(sys_get_temp_dir(), 'lv_cov_');
                if ($tmp !== false) {
                    file_put_contents($tmp, Storage::disk('r2')->get($key));
                    try {
                        $book->addMedia($tmp)->usingFileName((string) $ticket['original_filename'])->toMediaCollection('cover');
                    } catch (\Throwable) {
                        @unlink($tmp);
                    }
                }
            }
            $result['covers'] = $book->fresh('media')->coverUrls();
        }

        Cache::forget($this->cacheKey($uploadToken));

        // C2-AUTH-003: replacing an asset on a published book queues it for re-review;
        // existing buyers retain permanent access via user_books.
        if ($wasPublished) {
            $book->forceFill(['status' => 'in_review'])->save();
            $result['status'] = 'in_review';
        }

        AuditLog::query()->create([
            'actor_id' => $author->user_id,
            'action' => $wasPublished ? 'book.published_asset_replaced_queued_for_review' : 'author.asset_uploaded',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'before' => $wasPublished ? ['status' => 'published'] : null,
            'after' => [
                'asset_type' => $assetType,
                'size_bytes' => $sizeBytes,
                'checksum_sha256' => $realSha256,
                'status' => $wasPublished ? 'in_review' : $book->status,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $result;
    }

    /**
     * Validate magic bytes against declared asset type and compute real SHA-256 hash over the stream.
     * Returns null when magic bytes do not match the expected format.
     */
    private function validateMagicBytesAndHash(\Illuminate\Contracts\Filesystem\Filesystem $disk, string $key, string $assetType): ?string
    {
        $stream = $disk->readStream($key);
        if (! is_resource($stream)) {
            return null;
        }

        $header = '';
        $hashCtx = hash_init('sha256');
        $tmpZipPath = null;
        $tmpZipHandle = null;

        try {
            if ($assetType === 'epub' && class_exists(\ZipArchive::class)) {
                $candidate = tempnam(sys_get_temp_dir(), 'lv_epub_chk_');
                if ($candidate !== false) {
                    $tmpZipPath = $candidate;
                    $tmpZipHandle = fopen($tmpZipPath, 'wb');
                }
            }

            while (! feof($stream)) {
                $chunk = fread($stream, 8192);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                if (strlen($header) < 32) {
                    $header .= substr($chunk, 0, 32 - strlen($header));
                }
                hash_update($hashCtx, $chunk);
                if (is_resource($tmpZipHandle)) {
                    fwrite($tmpZipHandle, $chunk);
                }
            }
        } finally {
            fclose($stream);
            if (is_resource($tmpZipHandle)) {
                fclose($tmpZipHandle);
            }
        }

        $matches = match ($assetType) {
            'pdf' => str_starts_with($header, '%PDF-'),
            'epub' => $this->isValidEpubHeaderAndArchive($header, $tmpZipPath),
            'cover' => str_starts_with($header, "\xFF\xD8\xFF")
                || str_starts_with($header, "\x89PNG\r\n\x1A\n")
                || (strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP'),
            'audio' => str_starts_with($header, 'ID3')
                || (strlen($header) >= 2 && ord($header[0]) === 0xFF && (ord($header[1]) & 0xE0) === 0xE0)
                || (strlen($header) >= 8 && substr($header, 4, 4) === 'ftyp')
                || str_starts_with($header, 'OggS')
                || str_starts_with($header, 'ADIF'),
            default => false,
        };

        if ($tmpZipPath !== null) {
            @unlink($tmpZipPath);
        }

        return $matches ? hash_final($hashCtx) : null;
    }

    private function isValidEpubHeaderAndArchive(string $header, ?string $tmpZipPath): bool
    {
        if (! str_starts_with($header, "PK\x03\x04") && ! str_starts_with($header, "PK\x05\x06")) {
            return false;
        }

        if ($tmpZipPath !== null && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($tmpZipPath) !== true) {
                return false;
            }
            $mimetype = $zip->getFromName('mimetype');
            $zip->close();

            return is_string($mimetype) && str_contains(trim($mimetype), 'application/epub+zip');
        }

        return true;
    }

    private function cacheKey(string $token): string
    {
        return 'learnvow:presign:'.$token;
    }
}
