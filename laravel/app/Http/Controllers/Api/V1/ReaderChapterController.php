<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DeviceLimitExceededException;
use App\Http\Controllers\Controller;
use App\Services\DeviceService;
use App\Services\EntitlementService;
use App\Services\ReaderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReaderChapterController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
        private readonly EntitlementService $entitlements,
        private readonly DeviceService $devices,
    ) {}

    public function toc(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        return response()->json($this->reader->getTableOfContents($user, $book));
    }

    public function show(Request $request, string $slug, string $chapter): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $chapterModel = $this->reader->resolveChapter($book, $chapter);
        $sampleMode = $request->query('mode') === 'sample';

        // Re-validate entitlement via EntitlementService::resolve() on every chapter request
        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return response()->json([
                'message' => __('drm.errors.access_denied'),
                'error' => 'account_blocked',
            ], 403);
        }

        // Enforce 3-device limit on paid full-chapter streaming
        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        if ($isPaid && $user !== null && ! $sampleMode && in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            try {
                $this->devices->enforceForContentAccess(
                    user: $user,
                    deviceId: $request->header('X-Device-Id') ?: $request->query('device_id'),
                    deviceName: $request->header('X-Device-Name'),
                    platform: (string) ($request->header('X-Device-Platform') ?: 'web'),
                    userAgent: $request->userAgent(),
                );
            } catch (DeviceLimitExceededException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error' => 'device_limit_exceeded',
                    'manage_devices_url' => route('account.devices.index'),
                ], 403);
            } catch (AuthorizationException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error' => 'device_revoked',
                ], 403);
            }
        }

        try {
            $payload = $this->reader->streamChapter($user, $book, $chapterModel, $sampleMode);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => $user === null ? 'sample_limit_reached' : 'entitlement_required',
            ], 403);
        }

        $response = response()->json($payload);
        if ($isPaid) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    /**
     * Serve single-chapter XHTML strictly via a 15-minute cryptographically signed URL.
     * Re-validates EntitlementService::resolve() + 3-device limit server-side on EVERY call.
     */
    public function streamSigned(Request $request, string $slug, string $chapter): Response
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $chapterModel = $this->reader->resolveChapter($book, $chapter);

        $mode = (string) $request->query('mode', 'sample');

        // A signed URL is NOT a bearer token. When it names a user, the request must carry
        // that user's own session or Sanctum token — never resurrect the user from `uid`,
        // or a leaked/shared link would grant their paid access from any browser.
        $uid = (int) $request->query('uid', 0);
        if ($uid !== 0 && $uid !== (int) ($user?->id ?? 0)) {
            abort(403, __('drm.errors.access_denied'));
        }
        $targetUser = $user;

        $access = $this->entitlements->resolve($targetUser, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            abort(403, __('drm.errors.access_denied'));
        }

        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        if ($isPaid) {
            if ($mode === 'sample') {
                $totalChapters = max(1, $book->chapters()->count());
                $maxSample = $this->reader->maxSampleChapterNumber($book, $totalChapters);
                if ($chapterModel->chapter_number > $maxSample) {
                    abort(403, 'Sample chapter boundary exceeded.');
                }
            } else {
                if ($targetUser === null || ! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
                    abort(403, 'Entitlement is no longer active.');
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
        }

        $html = $this->reader->loadChapterHtml($chapterModel);
        $title = e($chapterModel->title);

        $xhtml = <<<HTML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="{$book->language}">
<head>
    <meta charset="utf-8" />
    <title>{$title}</title>
</head>
<body>
    <article data-chapter-number="{$chapterModel->chapter_number}">
        {$html}
    </article>
</body>
</html>
HTML;

        return response($xhtml, 200, [
            'Content-Type' => 'application/xhtml+xml; charset=UTF-8',
            'Cache-Control' => $isPaid ? 'private, no-store' : 'private, max-age=900',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    /**
     * Return a short-lived signed URL for streaming a fixed-layout PDF book.
     */
    public function pdfMeta(Request $request, string $slug): \Illuminate\Http\JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return response()->json([
                'message' => __('drm.errors.access_denied'),
            ], 403);
        }

        // Fixed-layout PDFs cannot be page-sliced into a sample, so a paid book is served
        // ONLY to a full entitlement. Guests preview it via the public sample excerpt on the
        // book page instead. Free / public-domain books resolve to ACCESS_OWNED and pass.
        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            return response()->json([
                'message' => __('drm.errors.pdf_entitlement_required'),
                'error' => 'entitlement_required',
            ], 403);
        }

        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        if ($isPaid && $user !== null) {
            try {
                $this->devices->enforceForContentAccess(
                    user: $user,
                    deviceId: $request->header('X-Device-Id') ?: $request->query('device_id'),
                    deviceName: $request->header('X-Device-Name'),
                    platform: (string) ($request->header('X-Device-Platform') ?: 'web'),
                    userAgent: $request->userAgent(),
                );
            } catch (DeviceLimitExceededException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error' => 'device_limit_exceeded',
                    'manage_devices_url' => route('account.devices.index'),
                ], 403);
            } catch (AuthorizationException $e) {
                return response()->json(['message' => $e->getMessage()], 403);
            }
        }

        $pdfFile = \App\Models\BookFile::query()
            ->where('book_id', $book->id)
            ->where('type', 'pdf')
            ->latest('id')
            ->first();

        if (! $pdfFile) {
            return response()->json([
                'message' => 'PDF file not found for this book.',
            ], 404);
        }

        $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'api.v1.books.pdf.stream',
            now()->addMinutes(15),
            [
                'slug' => $book->slug,
                'uid' => (int) ($user?->id ?? 0),
            ]
        );

        return response()->json([
            'data' => [
                'pdf_url' => $signedUrl,
                'page_count' => (int) ($book->page_count ?: 1),
                'is_fixed_layout' => true,
                'sample_only' => false,
                'sample_percent' => (int) ($book->sample_percent ?: 10),
            ],
        ]);
    }

    /**
     * Stream a fixed-layout PDF file from private storage via a signed URL with HTTP Range support.
     */
    public function streamPdf(Request $request, string $slug): \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\Response|\Illuminate\Http\JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();

        // A signed URL is NOT a bearer token: when it names a user, the request must carry
        // that user's own authenticated session or token.
        $expectedUid = (int) $request->query('uid', 0);
        if ($expectedUid !== 0 && $expectedUid !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => __('drm.errors.access_denied')], 403);
        }

        $book = $this->reader->findReadableBook($slug, $user);

        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return response()->json(['message' => __('drm.errors.access_denied')], 403);
        }

        // Re-validated on EVERY stream: a paid fixed-layout PDF leaves the server only for a
        // live OWNED or PREMIUM entitlement. Sample access never streams the file.
        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            return response()->json([
                'message' => __('drm.errors.pdf_entitlement_required'),
                'error' => 'entitlement_required',
            ], 403);
        }

        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        if ($isPaid && $user !== null) {
            try {
                $this->devices->enforceForContentAccess(
                    user: $user,
                    deviceId: $request->header('X-Device-Id') ?: $request->query('device_id'),
                    deviceName: $request->header('X-Device-Name'),
                    platform: (string) ($request->header('X-Device-Platform') ?: 'web'),
                    userAgent: $request->userAgent(),
                );
            } catch (DeviceLimitExceededException $e) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error' => 'device_limit_exceeded',
                    'manage_devices_url' => route('account.devices.index'),
                ], 403);
            } catch (AuthorizationException $e) {
                return response()->json(['message' => $e->getMessage()], 403);
            }
        }

        $pdfFile = \App\Models\BookFile::query()
            ->where('book_id', $book->id)
            ->where('type', 'pdf')
            ->latest('id')
            ->firstOrFail();

        $diskName = $pdfFile->disk ?: config('filesystems.default', 'local');
        $disk = \Illuminate\Support\Facades\Storage::disk($diskName);
        if (! $disk->exists($pdfFile->storage_path)) {
            return response()->json(['message' => 'PDF file missing from storage.'], 404);
        }

        $size = (int) $disk->size($pdfFile->storage_path);
        $isPaid = ! $book->is_free && ! $book->is_public_domain;
        $headers = [
            'Content-Type' => 'application/pdf',
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline; filename="' . $book->slug . '.pdf"',
            'Cache-Control' => $isPaid ? 'private, no-store' : 'private, max-age=900',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ];

        $rangeHeader = $request->header('Range');
        if ($rangeHeader && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            $start = $matches[1] !== '' ? (int) $matches[1] : 0;
            $end = $matches[2] !== '' ? (int) $matches[2] : ($size - 1);

            if ($matches[1] === '' && $matches[2] !== '') {
                $suffix = (int) $matches[2];
                $start = max(0, $size - $suffix);
                $end = $size - 1;
            }

            if ($start < 0 || $end >= $size || $start > $end) {
                return response('', 416, [
                    'Content-Range' => "bytes */{$size}",
                ]);
            }

            $length = $end - $start + 1;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
            $headers['Content-Length'] = (string) $length;

            // For S3/R2 disks, forward the byte Range directly to GetObject so we never stream from byte 0.
            if (config("filesystems.disks.{$diskName}.driver") === 's3' && method_exists($disk, 'getClient')) {
                $bucket = (string) config("filesystems.disks.{$diskName}.bucket");
                $prefix = trim((string) config("filesystems.disks.{$diskName}.root", ''), '/');
                $key = $prefix !== '' ? $prefix . '/' . ltrim($pdfFile->storage_path, '/') : ltrim($pdfFile->storage_path, '/');

                return response()->stream(function () use ($disk, $bucket, $key, $start, $end): void {
                    $result = $disk->getClient()->getObject([
                        'Bucket' => $bucket,
                        'Key' => $key,
                        'Range' => "bytes={$start}-{$end}",
                    ]);
                    $body = $result['Body'];
                    while (! $body->eof()) {
                        echo $body->read(65536);
                        if (ob_get_level() > 0) {
                            ob_flush();
                        }
                        flush();
                    }
                }, 206, $headers);
            }

            return response()->stream(function () use ($disk, $pdfFile, $start, $length): void {
                $stream = $disk->readStream($pdfFile->storage_path);
                if (! is_resource($stream)) {
                    return;
                }
                try {
                    if ($start > 0 && @fseek($stream, $start) !== 0) {
                        $remainingSkip = $start;
                        while ($remainingSkip > 0 && ! feof($stream)) {
                            $chunk = fread($stream, min(65536, $remainingSkip));
                            if ($chunk === false || $chunk === '') {
                                break;
                            }
                            $remainingSkip -= strlen($chunk);
                        }
                    }

                    $remaining = $length;
                    while ($remaining > 0 && ! feof($stream)) {
                        $chunk = fread($stream, min(65536, $remaining));
                        if ($chunk === false || $chunk === '') {
                            break;
                        }
                        echo $chunk;
                        $remaining -= strlen($chunk);
                        if (ob_get_level() > 0) {
                            ob_flush();
                        }
                        flush();
                    }
                } finally {
                    fclose($stream);
                }
            }, 206, $headers);
        }

        $headers['Content-Length'] = (string) $size;

        return response()->stream(function () use ($disk, $pdfFile): void {
            $stream = $disk->readStream($pdfFile->storage_path);
            if (! is_resource($stream)) {
                return;
            }
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, $headers);
    }

    public function search(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $query = (string) $request->query('q', '');

        $matches = $this->reader->searchInBook($user, $book, $query);

        return response()->json([
            'query' => trim($query),
            'count' => count($matches),
            'matches' => $matches,
        ]);
    }
}
