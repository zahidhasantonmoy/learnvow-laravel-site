<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreReaderSessionRequest;
use App\Services\ReaderSessionService;
use Illuminate\Http\JsonResponse;

class ReaderSessionController extends Controller
{
    public function __construct(
        private readonly ReaderSessionService $sessions,
    ) {}

    public function store(StoreReaderSessionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $session = $this->sessions->create(
            user: $request->user(),
            bookSlug: (string) $data['book_slug'],
            deviceId: (string) $request->header('X-Device-Id'),
            chapter: isset($data['chapter']) ? (int) $data['chapter'] : null,
            cfi: isset($data['cfi']) ? (string) $data['cfi'] : null,
        );

        return response()->json($session, 200, [
            'Cache-Control' => 'no-store',
        ]);
    }
}
