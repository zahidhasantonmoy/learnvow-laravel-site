<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AccountBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Author\AuthorApplicationRequest;
use App\Services\AuthorApplicationService;
use Illuminate\Http\JsonResponse;

class AuthorApplicationController extends Controller
{
    public function __construct(
        private readonly AuthorApplicationService $applications,
    ) {}

    public function store(AuthorApplicationRequest $request): JsonResponse
    {
        try {
            $author = $this->applications->apply(
                reader: $request->user(),
                data: $request->validated(),
                idDocument: $request->file('id_document'),
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (AccountBlockedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => $e->accountStatus,
            ], 403);
        }

        return response()->json([
            'message' => __('auth.author_application_submitted'),
            'author' => $author,
        ], 201);
    }
}
