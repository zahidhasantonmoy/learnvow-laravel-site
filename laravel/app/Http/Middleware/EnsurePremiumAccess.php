<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePremiumAccess
{
    /**
     * Block Premium features for banned, suspended, expired, or non-Premium users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->isBlocked() || ! $user->canUsePremium()) {
            $message = $user !== null && $user->isBlocked()
                ? __('auth.account_blocked', ['status' => $user->status])
                : __('auth.premium_required');

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $message,
                    'status' => $user?->status,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
