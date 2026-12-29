<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpCooldownException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use App\Services\SmsGatewayService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhoneVerificationController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly SmsGatewayService $gateway,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->phone_verified_at !== null) {
            return redirect()->intended(route('library.index'));
        }

        if ($request->boolean('change_phone')) {
            $request->session()->forget(['phone_verify_number', 'phone_verify_cooldown_until']);
        }

        $cooldownUntil = (int) $request->session()->get('phone_verify_cooldown_until', 0);
        $cooldownRemaining = max(0, $cooldownUntil - time());

        return view('auth.verify-phone', [
            'user' => $user,
            'pendingPhone' => $request->session()->get('phone_verify_number', $user->phone),
            'cooldownRemaining' => $cooldownRemaining,
            'otpGatewayEnabled' => $this->gateway->isOtpGatewayEnabled(),
            'noIndex' => true,
        ]);
    }

    public function requestOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
        ]);

        $normalized = PhoneNormalizer::normalize((string) $validated['phone']);
        $taken = User::query()
            ->where('phone', $normalized)
            ->where('id', '!=', $request->user()->id)
            ->exists();
        if ($taken) {
            return back()->withErrors(['phone' => __('auth.phone_taken')])->withInput();
        }

        try {
            $otp = $this->auth->requestOtp(
                rawPhone: $normalized,
                ipAddress: $request->ip(),
                purpose: 'phone_verify',
            );
        } catch (OtpCooldownException $e) {
            $request->session()->put('phone_verify_cooldown_until', now()->addSeconds($e->retryAfter)->timestamp);

            return back()->withErrors(['phone' => $e->getMessage()])->withInput();
        }

        $request->session()->put('phone_verify_number', $otp->phone);
        $request->session()->put('phone_verify_cooldown_until', now()->addSeconds(AuthService::OTP_RESEND_COOLDOWN_SECONDS)->timestamp);

        $msg = app()->getLocale() === 'bn'
            ? 'আপনার ফোনে ৬ ডিজিটের ভেরিফিকেশন কোড পাঠানো হয়েছে (মেয়াদ ১ ঘণ্টা)।'
            : 'A 6-digit verification code has been sent to your phone (valid for 1 hour).';

        return redirect()->route('phone.verify.notice')->with('status', $msg);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $this->auth->verifyPhoneForUser(
            user: $request->user(),
            rawPhone: (string) $validated['phone'],
            code: (string) $validated['code'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $request->session()->forget(['phone_verify_number', 'phone_verify_cooldown_until']);

        $msg = app()->getLocale() === 'bn'
            ? 'আপনার ফোন নম্বর সফলভাবে ভেরিফাই হয়েছে! এখন আপনি বই কিনতে ও পেমেন্ট করতে পারবেন।'
            : 'Your phone number is now verified! You can proceed with your purchase.';

        return redirect()->intended(route('library.index'))->with('status', $msg);
    }

    public function requestOtpApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
        ]);

        $normalized = PhoneNormalizer::normalize((string) $validated['phone']);
        $taken = User::query()
            ->where('phone', $normalized)
            ->where('id', '!=', $request->user()->id)
            ->exists();
        if ($taken) {
            return response()->json([
                'message' => __('auth.phone_taken'),
                'errors' => ['phone' => [__('auth.phone_taken')]],
            ], 422);
        }

        try {
            $otp = $this->auth->requestOtp(
                rawPhone: $normalized,
                ipAddress: $request->ip(),
                purpose: 'phone_verify',
            );
        } catch (OtpCooldownException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'retry_after' => $e->retryAfter,
            ], 429);
        }

        return response()->json([
            'message' => 'Phone verification OTP queued.',
            'phone' => $otp->phone,
            'expires_at' => $otp->expires_at?->toIso8601String(),
            'resend_cooldown_seconds' => AuthService::OTP_RESEND_COOLDOWN_SECONDS,
        ]);
    }

    public function verifyOtpApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->auth->verifyPhoneForUser(
            user: $request->user(),
            rawPhone: (string) $validated['phone'],
            code: (string) $validated['code'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'message' => 'Phone verified successfully.',
            'phone' => $user->phone,
            'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
        ]);
    }
}
