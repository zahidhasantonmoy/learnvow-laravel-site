<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetApiController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwords,
    ) {}

    public function forgot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ]);

        $this->passwords->sendResetLink((string) $validated['email']);

        return response()->json([
            'message' => 'If an account with that email exists, a password reset link has been sent.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        $this->passwords->resetPassword(
            email: (string) $validated['email'],
            token: (string) $validated['token'],
            password: (string) $validated['password'],
        );

        return response()->json([
            'message' => 'Password has been reset.',
        ]);
    }
}
