<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks purchases, payments, top-ups, gifts, subscriptions, and print orders
 * for any authenticated Reader or Author whose email address is not yet verified.
 */
class EnsureEmailIsVerifiedForPurchase
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! empty($user->email) && $user->email_verified_at === null) {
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

        return $next($request);
    }
}
