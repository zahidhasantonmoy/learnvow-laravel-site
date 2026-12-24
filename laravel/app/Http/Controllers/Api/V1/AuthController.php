<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AccountBlockedException;
use App\Exceptions\DeviceLimitExceededException;
use App\Exceptions\OtpCooldownException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailLoginRequest;
use App\Http\Requests\Auth\EmailRegisterRequest;
use App\Http\Requests\Auth\RequestOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
    ) {}

    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        try {
            $otp = $this->auth->requestOtp(
                rawPhone: $request->validated('phone'),
                ipAddress: $request->ip(),
            );
        } catch (AccountBlockedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => $e->accountStatus,
            ], 403);
        } catch (OtpCooldownException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'retry_after' => $e->retryAfter,
            ], 429)->header('Retry-After', (string) $e->retryAfter);
        }

        return response()->json([
            'message' => __('auth.otp_sent'),
            'phone' => $otp->phone,
            'expires_at' => $otp->expires_at->toIso8601String(),
            'resend_available_in' => AuthService::OTP_RESEND_COOLDOWN_SECONDS,
        ], 202);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deviceId = $this->resolveDeviceFingerprint($request, $data['device_id'] ?? null);

        try {
            $result = $this->auth->verifyOtp(
                rawPhone: $data['phone'],
                code: $data['code'],
                deviceId: $deviceId,
                deviceName: $data['device_name'] ?? null,
                platform: $data['platform'] ?? 'web',
                userAgent: $request->userAgent(),
                name: $data['name'] ?? null,
                referralCode: $data['referral_code'] ?? null,
            );
        } catch (AccountBlockedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => $e->accountStatus,
            ], 403);
        } catch (DeviceLimitExceededException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => 'device_limit_exceeded',
            ], 422);
        }

        $token = $this->auth->issueApiToken($result['user'], $result['device']);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'is_new_user' => $result['is_new_user'],
            'user' => $this->serializeUser($result['user']),
            'device' => [
                'id' => $result['device']->id,
                'device_id' => $result['device']->device_id,
                'device_name' => $result['device']->device_name,
                'platform' => $result['device']->platform,
            ],
        ]);
    }

    public function login(EmailLoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deviceId = $this->resolveDeviceFingerprint($request, $data['device_id'] ?? null);

        try {
            $result = $this->auth->loginWithEmail(
                email: $data['email'],
                password: $data['password'],
                deviceId: $deviceId,
                deviceName: $data['device_name'] ?? null,
                platform: $data['platform'] ?? 'web',
                userAgent: $request->userAgent(),
            );
        } catch (AccountBlockedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => $e->accountStatus,
            ], 403);
        } catch (DeviceLimitExceededException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => 'device_limit_exceeded',
            ], 422);
        }

        $token = $this->auth->issueApiToken($result['user'], $result['device']);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->serializeUser($result['user']),
            'device' => [
                'id' => $result['device']->id,
                'device_id' => $result['device']->device_id,
                'device_name' => $result['device']->device_name,
                'platform' => $result['device']->platform,
            ],
        ]);
    }

    public function register(EmailRegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $deviceId = $this->resolveDeviceFingerprint($request, $data['device_id'] ?? null);

        try {
            $result = $this->auth->registerWithEmail(
                name: $data['name'],
                email: $data['email'],
                password: $data['password'],
                rawPhone: $data['phone'] ?? null,
                deviceId: $deviceId,
                deviceName: $data['device_name'] ?? null,
                platform: $data['platform'] ?? 'web',
                userAgent: $request->userAgent(),
                referralCode: $data['referral_code'] ?? null,
            );
        } catch (DeviceLimitExceededException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => 'device_limit_exceeded',
            ], 422);
        }

        $token = $this->auth->issueApiToken($result['user'], $result['device']);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->serializeUser($result['user']),
            'device' => [
                'id' => $result['device']->id,
                'device_id' => $result['device']->device_id,
                'device_name' => $result['device']->device_name,
                'platform' => $result['device']->platform,
            ],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $deviceId = $request->header('X-Device-Id');

        if (
            (! is_string($deviceId) || trim($deviceId) === '')
            && $token !== null
            && isset($token->name)
            && str_starts_with((string) $token->name, 'device:')
        ) {
            $deviceId = substr((string) $token->name, 7);
        }

        if ($user !== null && is_string($deviceId) && trim($deviceId) !== '') {
            $user->devices()
                ->where('device_id', trim($deviceId))
                ->whereNull('revoked_at')
                ->update([
                    'fcm_token' => null,
                    'fcm_token_updated_at' => null,
                ]);
        }

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    private function resolveDeviceFingerprint(Request $request, ?string $deviceId): string
    {
        $headerDeviceId = $request->header('X-Device-Id');
        if (is_string($headerDeviceId) && trim($headerDeviceId) !== '') {
            return trim($headerDeviceId);
        }

        if (is_string($deviceId) && trim($deviceId) !== '') {
            return trim($deviceId);
        }

        return 'fp-'.substr(hash('sha256', ($request->userAgent() ?? 'client').'|'.$request->ip()), 0, 32);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'locale' => $user->locale,
            'plan' => $user->plan,
            'status' => $user->status,
            'roles' => $user->getRoleNames()->values()->all(),
        ];
    }
}
