<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PresignedUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Local/CI signed PUT receiver mirroring Cloudflare R2's direct presigned PUT contract.
 * In production with R2 S3 credentials configured, uploads go straight to R2 and never hit this endpoint.
 */
class LocalPresignedUploadController extends Controller
{
    public function __construct(
        private readonly PresignedUploadService $uploads,
    ) {}

    public function put(Request $request, string $token): JsonResponse
    {
        $this->uploads->receiveLocalFallbackPut($token, $request->getContent());

        return response()->json(['uploaded' => true]);
    }
}
