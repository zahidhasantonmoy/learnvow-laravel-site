<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\AccountBlockedException;
use App\Exceptions\DeviceLimitExceededException;
use App\Exceptions\OtpCooldownException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailLoginRequest;
use App\Http\Requests\Auth\RequestOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class WebAuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
    ) {}

    public function showLogin(Request $request): View
    {
        if ($request->boolean('change_phone')) {
            $request->session()->forget(['otp_phone', 'otp_cooldown_until']);
        }

        $this->rememberIntendedTarget($request);

        return view('auth.login');
    }

    /**
     * Honour an explicit ?redirect= target from a Guest CTA (e.g. "Buy now" on a book page),
     * so postLoginRedirect()'s redirect()->intended() returns the visitor to where they were.
     * Only same-site relative paths are accepted — never an absolute or protocol-relative URL.
     */
    private function rememberIntendedTarget(Request $request): void
    {
        $redirect = $request->query('redirect');

        if (! is_string($redirect) || $redirect === '') {
            return;
        }

        if (! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return;
        }

        // Never bounce the visitor back into the login/auth flow itself.
        if (preg_match('#^/(en/|bn/)?(login|forgot-password|reset-password|auth/)#', $redirect) === 1) {
            return;
        }

        $request->session()->put('url.intended', $redirect);
    }

    public function requestOtp(RequestOtpRequest $request): RedirectResponse
    {
        try {
            $otp = $this->auth->requestOtp(
                rawPhone: $request->validated('phone'),
                ipAddress: $request->ip(),
            );
        } catch (AccountBlockedException $e) {
            return back()->withErrors(['phone' => $e->getMessage()])->withInput();
        } catch (OtpCooldownException $e) {
            $request->session()->put('otp_cooldown_until', now()->addSeconds($e->retryAfter)->timestamp);

            return back()
                ->withErrors(['phone' => $e->getMessage()])
                ->withInput();
        }

        $request->session()->put('otp_phone', $otp->phone);
        $request->session()->put('otp_cooldown_until', now()->addSeconds(AuthService::OTP_RESEND_COOLDOWN_SECONDS)->timestamp);

        return redirect()
            ->route('login')
            ->with('status', __('auth.otp_sent'));
    }

    public function verifyOtp(VerifyOtpRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $deviceId = $this->resolveWebDeviceId($request, $data['device_id'] ?? null);

        try {
            $result = $this->auth->verifyOtp(
                rawPhone: $data['phone'],
                code: $data['code'],
                deviceId: $deviceId,
                deviceName: $data['device_name'] ?? 'Web Browser',
                platform: 'web',
                userAgent: $request->userAgent(),
                name: $data['name'] ?? null,
                referralCode: $data['referral_code'] ?? null,
            );
        } catch (AccountBlockedException|DeviceLimitExceededException $e) {
            return back()->withErrors(['phone' => $e->getMessage()])->withInput();
        }

        Auth::guard('web')->login($result['user'], true);
        $request->session()->regenerate();
        Cookie::queue(Cookie::make('learnvow_device_id', $deviceId, 60 * 24 * 365, '/', null, null, true, false, 'lax'));

        return $this->postLoginRedirect($result['user']);
    }

    public function loginWithEmail(EmailLoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $deviceId = $this->resolveWebDeviceId($request, $data['device_id'] ?? null);

        try {
            $result = $this->auth->loginWithEmail(
                email: $data['email'],
                password: $data['password'],
                deviceId: $deviceId,
                deviceName: $data['device_name'] ?? 'Web Browser',
                platform: 'web',
                userAgent: $request->userAgent(),
            );
        } catch (AccountBlockedException|DeviceLimitExceededException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        Auth::guard('web')->login($result['user'], true);
        $request->session()->regenerate();
        Cookie::queue(Cookie::make('learnvow_device_id', $deviceId, 60 * 24 * 365, '/', null, null, true, false, 'lax'));

        return $this->postLoginRedirect($result['user']);
    }

    public function registerWithEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:32'],
            'referral_code' => ['nullable', 'string', 'max:24'],
        ]);

        $deviceId = $this->resolveWebDeviceId($request, null);

        try {
            $result = $this->auth->registerWithEmail(
                name: (string) $data['name'],
                email: (string) $data['email'],
                password: (string) $data['password'],
                rawPhone: $data['phone'] ?? null,
                deviceId: $deviceId,
                deviceName: 'Web Browser',
                platform: 'web',
                userAgent: $request->userAgent(),
                referralCode: $data['referral_code'] ?? null,
            );
        } catch (AccountBlockedException|DeviceLimitExceededException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        Auth::guard('web')->login($result['user'], true);
        $request->session()->regenerate();
        Cookie::queue(Cookie::make('learnvow_device_id', $deviceId, 60 * 24 * 365, '/', null, null, true, false, 'lax'));

        $msg = app()->getLocale() === 'bn'
            ? 'স্বাগতম! আপনার ইমেইলে ৬ ডিজিটের ভেরিফিকেশন কোড ও লিংক পাঠানো হয়েছে।'
            : 'Welcome to LearnVow! We sent a 6-digit verification code and link to your email.';

        return redirect()->route('verification.notice')->with('status', $msg);
    }

    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['google' => __('auth.google_unavailable')]);
        }

        $email = $googleUser->getEmail();
        if (! is_string($email) || $email === '') {
            return redirect()->route('login')->withErrors(['google' => __('auth.google_unavailable')]);
        }

        $deviceId = $this->resolveWebDeviceId($request, null);

        try {
            $result = $this->auth->loginOrRegisterWithGoogle(
                googleId: (string) $googleUser->getId(),
                email: $email,
                name: (string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'LearnVow Reader'),
                deviceId: $deviceId,
                deviceName: 'Web Browser (Google)',
                platform: 'web',
                userAgent: $request->userAgent(),
            );
        } catch (AccountBlockedException|DeviceLimitExceededException $e) {
            return redirect()->route('login')->withErrors(['google' => $e->getMessage()]);
        }

        Auth::guard('web')->login($result['user'], true);
        $request->session()->regenerate();
        Cookie::queue(Cookie::make('learnvow_device_id', $deviceId, 60 * 24 * 365, '/', null, null, true, false, 'lax'));

        return $this->postLoginRedirect($result['user']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function postLoginRedirect(\App\Models\User $user): RedirectResponse
    {
        $fallback = $user->hasRole('print-partner') ? url('/print-partner') : route('home');

        return redirect()->intended($fallback);
    }

    private function resolveWebDeviceId(Request $request, ?string $provided): string
    {
        if (is_string($provided) && trim($provided) !== '') {
            return trim($provided);
        }

        $cookieDeviceId = $request->cookie('learnvow_device_id');
        if (is_string($cookieDeviceId) && trim($cookieDeviceId) !== '') {
            return trim($cookieDeviceId);
        }

        return 'web-'.Str::uuid()->toString();
    }
}
