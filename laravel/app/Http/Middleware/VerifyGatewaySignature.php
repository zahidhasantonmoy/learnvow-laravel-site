<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies HMAC-SHA256 signatures from the private LearnVow Android SMS & MFS Gateway device.
 * Header contract:
 *   X-Gateway-Timestamp: Unix epoch seconds
 *   X-Gateway-Signature: hex(hmac_sha256(timestamp + "." + rawBody, GATEWAY_DEVICE_SECRET))
 */
class VerifyGatewaySignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = trim((string) config('learnvow.gateway.secret', ''));
        if ($secret === '') {
            return response()->json(['message' => 'Gateway secret is not configured on server.'], 503);
        }

        $timestamp = trim((string) $request->header('X-Gateway-Timestamp', ''));
        $signature = trim((string) $request->header('X-Gateway-Signature', ''));

        if ($timestamp === '' || ! ctype_digit($timestamp) || $signature === '') {
            return response()->json(['message' => 'Missing gateway authentication headers.'], 401);
        }

        $window = (int) config('learnvow.gateway.replay_window_seconds', 300);
        if (abs(time() - (int) $timestamp) > $window) {
            return response()->json(['message' => 'Gateway request timestamp expired.'], 401);
        }

        $rawBody = in_array($request->method(), ['GET', 'HEAD'], true) ? '' : $request->getContent();
        $payload = $timestamp.'.'.$rawBody;
        $expected = hash_hmac('sha256', $payload, $secret);

        if (! hash_equals($expected, strtolower($signature))) {
            return response()->json(['message' => 'Invalid gateway signature.'], 401);
        }

        return $next($request);
    }
}
