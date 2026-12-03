<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function __construct(
        private readonly EmailVerificationService $verification,
    ) {}

    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->email_verified_at !== null || empty($user->email)) {
            return redirect()->route('library.index');
        }

        return view('auth.verify-email', [
            'user' => $user,
            'noIndex' => true,
        ]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $ok = $this->verification->verifyCode(
            user: $request->user(),
            rawCode: (string) $validated['code'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if (! $ok) {
            $msg = app()->getLocale() === 'bn'
                ? 'ভেরিফিকেশন কোডটি সঠিক নয় বা মেয়াদ শেষ হয়ে গেছে। নতুন কোড পাঠান।'
                : 'Invalid or expired verification code. Please request a new code.';

            return back()->withErrors(['code' => $msg]);
        }

        $msg = app()->getLocale() === 'bn'
            ? 'আপনার ইমেইল সফলভাবে ভেরিফাই হয়েছে! এখন আপনি বই কিনতে ও সাবস্ক্রিপশন নিতে পারবেন।'
            : 'Your email has been verified! You can now purchase books and subscriptions.';

        return redirect()->intended(route('library.index'))->with('status', $msg);
    }

    public function verifyLink(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        if (! $this->verification->verifySignedHash($user, $hash, $request->ip(), $request->userAgent())) {
            abort(403, 'Invalid email verification link.');
        }

        $msg = app()->getLocale() === 'bn'
            ? 'আপনার ইমেইল সফলভাবে ভেরিফাই হয়েছে!'
            : 'Your email address has been verified!';

        if ($request->user() !== null) {
            return redirect()->route('library.index')->with('status', $msg);
        }

        return redirect()->route('login')->with('status', $msg);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return redirect()->route('library.index');
        }

        $this->verification->sendWelcomeAndVerification($user);

        $msg = app()->getLocale() === 'bn'
            ? 'আপনার ইমেইলে নতুন ৬ ডিজিটের ভেরিফিকেশন কোড ও লিংক পাঠানো হয়েছে।'
            : 'A fresh 6-digit verification code and link have been sent to your email.';

        return back()->with('status', $msg);
    }

    public function verifyCodeApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $ok = $this->verification->verifyCode(
            user: $request->user(),
            rawCode: (string) $validated['code'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        if (! $ok) {
            return response()->json([
                'message' => 'Invalid or expired verification code.',
            ], 422);
        }

        return response()->json([
            'message' => 'Email verified successfully.',
            'email_verified_at' => $request->user()->fresh()->email_verified_at?->toIso8601String(),
        ]);
    }

    public function resendApi(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return response()->json(['message' => 'Email is already verified.']);
        }

        $this->verification->sendWelcomeAndVerification($user);

        return response()->json([
            'message' => 'Verification code and link sent to your email.',
        ]);
    }
}
