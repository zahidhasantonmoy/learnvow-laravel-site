<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies Meta X-Hub-Signature-256 HMAC-SHA256 signature against the raw request body.
 */
class VerifyMetaWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('bot.meta.require_signature', true)) {
            return $next($request);
        }

        $appSecret = (string) config('bot.meta.app_secret', '');
        if ($appSecret === '') {
            Log::warning('Meta webhook rejected: META_APP_SECRET is not configured.');

            return response()->json(['error' => 'Webhook secret not configured.'], 503);
        }

        $header = (string) $request->header('X-Hub-Signature-256', '');
        if ($header === '' || ! str_starts_with($header, 'sha256=')) {
            return response()->json(['error' => 'Missing or invalid webhook signature header.'], 403);
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);
        if (! hash_equals($expected, $header)) {
            Log::warning('Meta webhook signature mismatch.', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid webhook signature.'], 403);
        }

        return $next($request);
    }
}
