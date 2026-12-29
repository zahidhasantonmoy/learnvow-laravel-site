<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DeviceLimitExceededException;
use App\Http\Controllers\Controller;
use App\Models\AudiobookProgress;
use App\Models\Book;
use App\Models\BookChapter;
use App\Services\DeviceService;
use App\Services\EntitlementService;
use App\Services\ReaderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AudiobookController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
        private readonly EntitlementService $entitlements,
        private readonly DeviceService $devices,
    ) {}

    /**
     * List audiobook chapters with signed streaming links (raw audio_path is NEVER exposed).
     */
    public function chapters(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return response()->json(['message' => __('drm.errors.access_denied')], 403);
        }

        $hasFull = in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true);
        $chapters = $book->chapters()->get();
        $maxSample = $this->reader->maxSampleChapterNumber($book, max(1, $chapters->count()));

        $expiresAt = now()->addMinutes(15);

        $items = $chapters->map(function (BookChapter $ch) use ($book, $user, $hasFull, $maxSample, $expiresAt): array {
            $unlocked = $book->is_free || $book->is_public_domain || $hasFull || $ch->chapter_number <= $maxSample;
            $hasAudio = $ch->audio_path !== null || $ch->audio_duration_seconds !== null;

            return [
                'id' => $ch->id,
                'chapter_number' => $ch->chapter_number,
                'title' => $ch->title,
                'title_en' => $ch->title_en,
                'audio_duration_seconds' => $ch->audio_duration_seconds,
                'has_audio' => $hasAudio,
                'unlocked' => $unlocked,
                'signed_audio_url' => ($unlocked && $hasAudio)
                    ? URL::temporarySignedRoute('api.v1.audiobook.stream', $expiresAt, [
                        'slug' => $book->slug,
                        'chapter' => $ch->id,
                        'uid' => $user?->id ?? 0,
                    ])
                    : null,
            ];
        })->values();

        return response()->json([
            'book_slug' => $book->slug,
            'book_type' => $book->book_type,
            'has_audiobook' => $book->has_audiobook,
            'entitlement' => $access,
            'chapters' => $items,
        ]);
    }

    /**
     * Stream an audiobook chapter via 15-minute signed URL with server-side entitlement + 3-device check.
     */
    public function streamChapter(Request $request, string $slug, string $chapter): StreamedResponse|Response
    {
        $user = $request->user('sanctum') ?? $request->user();

        // A signed URL is NOT a bearer token. When it names a user, the request must carry
        // that user's own session or Sanctum token.
        $uid = (int) $request->query('uid', 0);
        if ($uid !== 0 && $uid !== (int) ($user?->id ?? 0)) {
            abort(403, __('drm.errors.access_denied'));
        }
        $targetUser = $user;

        $book = $this->reader->findReadableBook($slug, $targetUser);
        $chapterModel = $this->reader->resolveChapter($book, $chapter);

        $access = $this->entitlements->resolve($targetUser, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            abort(403, __('drm.errors.access_denied'));
        }

        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        $maxSample = $this->reader->maxSampleChapterNumber($book, max(1, $book->chapters()->count()));

        if ($isPaid && $chapterModel->chapter_number > $maxSample) {
            if ($targetUser === null || ! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
                abort(403, __('drm.errors.entitlement_required'));
            }

            try {
                $this->devices->enforceForContentAccess(
                    user: $targetUser,
                    deviceId: $request->header('X-Device-Id') ?: $request->query('device_id'),
                    deviceName: $request->header('X-Device-Name'),
                    platform: (string) ($request->header('X-Device-Platform') ?: 'web'),
                    userAgent: $request->userAgent(),
                );
            } catch (DeviceLimitExceededException|AuthorizationException $e) {
                abort(403, $e->getMessage());
            }
        }

        $disk = $chapterModel->audio_disk ?: 'r2';
        $audioPath = $chapterModel->audio_path;
        $storage = Storage::disk($disk);
        $hasFile = $audioPath !== null && $storage->exists($audioPath);
        $size = $hasFile ? (int) $storage->size($audioPath) : 0;

        $headers = [
            'Content-Type' => 'audio/mpeg',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => $isPaid ? 'private, no-store' : 'private, max-age=900',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ];

        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        $rangeHeader = $request->header('Range');
        if (is_string($rangeHeader) && trim($rangeHeader) !== '') {
            $range = trim($rangeHeader);

            if (preg_match('/^bytes=(\d*)-(\d*)$/i', $range, $matches) !== 1) {
                return $this->rangeNotSatisfiable($size);
            }

            $startRaw = $matches[1];
            $endRaw = $matches[2];

            if (($startRaw === '' && $endRaw === '') || $size === 0) {
                return $this->rangeNotSatisfiable($size);
            }

            if ($startRaw === '') {
                $suffixLength = (int) $endRaw;
                if ($suffixLength <= 0) {
                    return $this->rangeNotSatisfiable($size);
                }
                $start = max(0, $size - $suffixLength);
                $end = $size - 1;
            } else {
                $start = (int) $startRaw;
                if ($start >= $size) {
                    return $this->rangeNotSatisfiable($size);
                }

                if ($endRaw === '') {
                    $end = $size - 1;
                } else {
                    $end = (int) $endRaw;
                    if ($end < $start) {
                        return $this->rangeNotSatisfiable($size);
                    }
                    $end = min($end, $size - 1);
                }
            }

            $status = 206;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        $length = $size > 0 ? ($end - $start + 1) : 0;
        $headers['Content-Length'] = (string) $length;

        if (! $hasFile || $length <= 0) {
            return response('', $status, $headers);
        }

        return response()->stream(function () use ($storage, $audioPath, $start, $length): void {
            $stream = $storage->readStream($audioPath);
            if (! is_resource($stream)) {
                return;
            }

            try {
                if ($start > 0) {
                    $meta = stream_get_meta_data($stream);
                    if (! empty($meta['seekable'])) {
                        fseek($stream, $start);
                    } else {
                        $toSkip = $start;
                        while ($toSkip > 0 && ! feof($stream)) {
                            $chunk = fread($stream, min(8192, $toSkip));
                            if ($chunk === false || $chunk === '') {
                                break;
                            }
                            $toSkip -= strlen($chunk);
                        }
                    }
                }

                $remaining = $length;
                while ($remaining > 0 && ! feof($stream)) {
                    $chunk = fread($stream, min(8192, $remaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
            } finally {
                fclose($stream);
            }
        }, $status, $headers);
    }

    private function rangeNotSatisfiable(int $size): Response
    {
        return response('', 416, [
            'Accept-Ranges' => 'bytes',
            'Content-Range' => "bytes */{$size}",
        ]);
    }

    public function showProgress(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->firstOrFail();

        $progress = AudiobookProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->first();

        return response()->json(['data' => $progress]);
    }

    /**
     * Idempotent audiobook playback position upsert (same pattern as reading-progress).
     */
    public function upsertProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id', 'required_without:book_slug'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug', 'required_without:book_id'],
            'chapter_id' => ['nullable', 'integer', 'exists:book_chapters,id'],
            'position_seconds' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'playback_rate' => ['nullable', 'numeric', 'min:0.5', 'max:3.0'],
            'listened_seconds' => ['nullable', 'integer', 'min:0'],
            'device_id' => ['nullable', 'string', 'max:128'],
        ]);

        $book = isset($validated['book_id'])
            ? Book::query()->findOrFail($validated['book_id'])
            : Book::query()->where('slug', $validated['book_slug'])->firstOrFail();

        $existing = AudiobookProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->first();

        $listened = isset($validated['listened_seconds'])
            ? max((int) ($existing?->listened_seconds ?? 0), (int) $validated['listened_seconds'])
            : (int) ($existing?->listened_seconds ?? 0);

        $progress = AudiobookProgress::upsertForUserBook($request->user()->id, $book->id, [
            'chapter_id' => $validated['chapter_id'] ?? $existing?->chapter_id,
            'position_seconds' => (int) $validated['position_seconds'],
            'duration_seconds' => $validated['duration_seconds'] ?? ($existing?->duration_seconds ?? 0),
            'playback_rate' => $validated['playback_rate'] ?? ($existing?->playback_rate ?? 1.00),
            'listened_seconds' => $listened,
            'device_id' => $validated['device_id'] ?? $existing?->device_id,
        ]);

        return response()->json(['data' => $progress]);
    }
}
