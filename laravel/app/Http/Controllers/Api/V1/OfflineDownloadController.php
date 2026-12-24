<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DeviceLimitExceededException;
use App\Http\Controllers\Controller;
use App\Http\Resources\OfflineDownloadResource;
use App\Models\Book;
use App\Models\OfflineDownload;
use App\Services\DeviceService;
use App\Services\EntitlementService;
use App\Services\ReaderService;
use App\Services\WatermarkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OfflineDownloadController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
        private readonly EntitlementService $entitlements,
        private readonly DeviceService $devices,
        private readonly WatermarkService $watermarks,
    ) {}

    /**
     * List the authenticated user's offline download grants (never exposing storage_path).
     */
    public function index(Request $request): JsonResponse
    {
        $grants = OfflineDownload::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => OfflineDownloadResource::collection($grants),
        ]);
    }

    /**
     * Request a queued/cached Social-DRM watermarked EPUB for an entitled paid book,
     * or return the direct DRM-free download link for free/public-domain books.
     */
    public function requestDownload(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return response()->json([
                'message' => __('drm.errors.access_denied'),
                'error' => 'account_blocked',
            ], 403);
        }

        if ($book->is_free || $book->is_public_domain) {
            return response()->json([
                'is_drm_free' => true,
                'is_watermarked' => false,
                'label' => __('drm.drm_free_badge'),
                'download_url' => route('api.v1.books.download_free', ['slug' => $book->slug]),
            ]);
        }

        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            return response()->json([
                'message' => __('drm.errors.entitlement_required'),
                'error' => 'entitlement_required',
            ], 403);
        }

        $deviceId = $request->header('X-Device-Id') ?: $request->input('device_id');

        try {
            $this->devices->enforceForContentAccess(
                user: $user,
                deviceId: is_string($deviceId) ? $deviceId : null,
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

        $result = $this->watermarks->requestOfflineDownload(
            user: $user,
            book: $book,
            deviceId: is_string($deviceId) ? $deviceId : null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $statusCode = $result['grant']->status === 'ready' ? 200 : 202;

        return response()->json([
            'data' => new OfflineDownloadResource($result['grant']),
            'cached' => $result['cached'],
            'signed_url' => $result['signed_url'],
            'signed_url_expires_at' => $result['expires_at'],
        ], $statusCode);
    }

    /**
     * Stream a cached Social-DRM watermarked EPUB via a 15-minute signed URL.
     * Re-validates EntitlementService::resolve() AND 3-device limit on every download.
     */
    public function downloadSigned(Request $request, OfflineDownload $offlineDownload): Response
    {
        $user = $request->user('sanctum') ?? $request->user();

        // A signed URL is NOT a bearer token. When it names a user, the request must carry
        // that user's own session or Sanctum token.
        $uid = (int) $request->query('uid', 0);
        if ($uid !== 0 && $uid !== (int) ($user?->id ?? 0)) {
            abort(403, __('drm.errors.access_denied'));
        }
        $targetUser = $user;

        if ($targetUser === null || $targetUser->id !== $offlineDownload->user_id) {
            abort(403, __('drm.errors.access_denied'));
        }

        $deviceId = $request->header('X-Device-Id') ?: $request->query('device_id');

        try {
            $this->devices->enforceForContentAccess(
                user: $targetUser,
                deviceId: is_string($deviceId) ? $deviceId : null,
                deviceName: $request->header('X-Device-Name'),
                platform: (string) ($request->header('X-Device-Platform') ?: 'web'),
                userAgent: $request->userAgent(),
            );

            $binary = $this->watermarks->consumeWatermarkedDownload(
                grant: $offlineDownload,
                user: $targetUser,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (DeviceLimitExceededException|AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        $filename = ($offlineDownload->book?->slug ?: 'learnvow-book').'-licensed.epub';

        return response($binary, 200, [
            'Content-Type' => 'application/epub+zip',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-LearnVow-DRM' => 'social-watermark',
        ]);
    }

    /**
     * Direct, unwatermarked, DRM-free EPUB download for free / public-domain books ONLY.
     */
    public function downloadFree(Request $request, string $slug): Response
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = Book::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();

        try {
            $binary = $this->watermarks->buildFreeEpubBinary(
                book: $book,
                user: $user,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        $filename = $book->slug.'-drm-free.epub';

        return response($binary, 200, [
            'Content-Type' => 'application/epub+zip',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-LearnVow-DRM' => 'none',
        ]);
    }
}
