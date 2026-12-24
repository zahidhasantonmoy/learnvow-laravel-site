<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AccountBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Author\AuthorApplicationRequest;
use App\Models\Author;
use App\Services\AuthorApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorApplicationController extends Controller
{
    public function __construct(
        private readonly AuthorApplicationService $applications,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $author = Author::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $application = $author !== null ? [
            'status' => $author->status,
            'rejection_reason' => $author->rejection_reason,
            'submitted_at' => $author->created_at?->toIso8601String(),
            'approved_at' => $author->approved_at?->toIso8601String(),
        ] : null;

        $canApply = ! $user->isBlocked()
            && ! $user->hasRole('author')
            && ($author === null || $author->status === 'rejected');

        return response()->json([
            'application' => $application,
            'status' => $application['status'] ?? null,
            'rejection_reason' => $application['rejection_reason'] ?? null,
            'submitted_at' => $application['submitted_at'] ?? null,
            'approved_at' => $application['approved_at'] ?? null,
            'can_apply' => $canApply,
            'roles' => $user->getRoleNames()->values(),
        ]);
    }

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
