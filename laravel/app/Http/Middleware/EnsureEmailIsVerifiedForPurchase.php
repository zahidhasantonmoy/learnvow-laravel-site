<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks purchases, payments, top-ups, gifts, subscriptions, and print orders
 * for any authenticated Reader or Author who has not verified their phone number
 * (or whose registered email address is still unverified).
 * Free readers can browse and read free books without any verification barrier.
 */
class EnsureEmailIsVerifiedForPurchase
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // 1. If user registered with an email that is still unverified, require email verification first.
        if (! empty($user->email) && $user->email_verified_at === null) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Please verify your email address before making a purchase.',
                    'requires_email_verification' => true,
                ], 403);
            }

            $message = app()->getLocale() === 'bn'
                ? 'যেকোনো বই কেনা, সাবস্ক্রিপশন বা পেমেন্ট করার আগে আপনার ইমেইল ভেরিফাই করুন।'
                : 'Please verify your email address before making a purchase or payment.';

            return redirect()
                ->route('verification.notice')
                ->with('status', $message);
        }

        // 2. Mandatory phone verification before ANY purchase/payment (Reader + Author).
        if ($user->phone_verified_at === null) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Please verify your phone number via SMS OTP before making a purchase.',
                    'requires_phone_verification' => true,
                ], 403);
            }

            $request->session()->put('url.intended', $request->fullUrl());

            $message = app()->getLocale() === 'bn'
                ? 'যেকোনো বই কেনা, সাবস্ক্রিপশন বা পেমেন্ট করার আগে আপনার ফোন নম্বর SMS OTP দিয়ে ভেরিফাই করুন।'
                : 'Please verify your phone number via SMS OTP before making a purchase or payment.';

            return redirect()
                ->route('phone.verify.notice')
                ->with('status', $message);
        }

        return $next($request);
    }
}
