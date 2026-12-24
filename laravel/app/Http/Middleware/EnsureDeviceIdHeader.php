<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceIdHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        // Session/cookie-authenticated web and API requests remain compatible.
        if (! is_string($bearer) || $bearer === '') {
            return $next($request);
        }

        $rawHeader = $request->header('X-Device-Id');
        $deviceId = is_string($rawHeader) ? trim($rawHeader) : '';

        if ($deviceId === '') {
            return response()->json([
                'message' => 'X-Device-Id header is required for authenticated app requests.',
                'error' => 'device_id_required',
                'errors' => [
                    'X-Device-Id' => ['X-Device-Id header is required.'],
                    'device_id' => ['The device id is required.'],
                ],
            ], 422);
        }

        if (mb_strlen($deviceId) > 128) {
            return response()->json([
                'message' => 'X-Device-Id must be between 1 and 128 characters.',
                'error' => 'device_id_invalid',
                'errors' => [
                    'X-Device-Id' => ['X-Device-Id must not exceed 128 characters.'],
                    'device_id' => ['The device id must not exceed 128 characters.'],
                ],
            ], 422);
        }

        $tokenName = '';
        try {
            $accessToken = Sanctum::personalAccessTokenModel()::findToken($bearer);
            if ($accessToken !== null && isset($accessToken->name)) {
                $tokenName = (string) $accessToken->name;
            }
        } catch (\Throwable) {
            $tokenName = '';
        }

        if ($tokenName === '') {
            $token = $request->user()?->currentAccessToken();
            $tokenName = $token !== null && isset($token->name) ? (string) $token->name : '';
        }

        if (str_starts_with($tokenName, 'device:')) {
            $expectedDeviceId = substr($tokenName, 7);

            if ($expectedDeviceId !== $deviceId) {
                return response()->json([
                    'message' => 'X-Device-Id does not match the authenticated device token.',
                    'error' => 'device_mismatch',
                ], 403);
            }
        }

        $request->attributes->set('device_id', $deviceId);

        return $next($request);
    }
}
