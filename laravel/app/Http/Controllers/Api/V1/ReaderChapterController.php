<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DeviceLimitExceededException;
use App\Http\Controllers\Controller;
use App\Models\User;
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
        $uid = (int) $request->query('uid', 0);
        $targetUser = $user ?? ($uid > 0 ? User::query()->find($uid) : null);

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
