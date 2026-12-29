<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Reader account profile, privacy choices, and self-service account deletion (READER-005).
 * Strictly whitelists editable fields so role/plan/status escalation is impossible.
 */
class AccountProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
            'noIndex' => true,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'locale' => ['required', 'in:en,bn'],
            'country' => ['nullable', 'string', 'size:2'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $before = ['name' => $user->name, 'locale' => $user->locale, 'country' => $user->country];

        // Explicitly whitelist ONLY safe profile attributes — never role, plan, or status.
        $user->forceFill([
            'name' => trim((string) $validated['name']),
            'locale' => $validated['locale'],
            'country' => ! empty($validated['country']) ? strtoupper((string) $validated['country']) : $user->country,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'account.profile_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => $before,
            'after' => ['name' => $user->name, 'locale' => $user->locale, 'country' => $user->country],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('status', 'Profile updated.');
    }

    public function updateApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'locale' => ['sometimes', 'required', 'in:en,bn'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $before = ['name' => $user->name, 'locale' => $user->locale, 'country' => $user->country];

        $updates = [];
        if (array_key_exists('name', $validated)) {
            $updates['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('locale', $validated)) {
            $updates['locale'] = $validated['locale'];
        }
        if (array_key_exists('country', $validated) && ! empty($validated['country'])) {
            $updates['country'] = strtoupper((string) $validated['country']);
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'account.profile_updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => $before,
                'after' => ['name' => $user->name, 'locale' => $user->locale, 'country' => $user->country],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'locale' => $user->locale,
                'country' => $user->country,
                'roles' => $user->getRoleNames()->values()->all(),
                'plan' => $user->plan,
            ],
        ]);
    }

    public function destroy(Request $request, AccountDeletionService $deletions): RedirectResponse
    {
        $request->validate([
            'confirm_delete' => ['required', 'in:DELETE'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return back()->withErrors(['confirm_delete' => 'The sole Super Admin account cannot be self-deleted.']);
        }

        $deletions->delete($user, $request->ip(), $request->userAgent());

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account has been permanently deactivated and anonymized.');
    }

    public function destroyApi(Request $request, AccountDeletionService $deletions): JsonResponse
    {
        $request->validate([
            'confirm_delete' => ['required', 'in:DELETE'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $deletions->delete($user, $request->ip(), $request->userAgent());

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['deleted' => true]);
    }

    public function updatePasswordApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->password === null || ! Hash::check((string) $validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided password does not match your current password.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $currentToken = $user->currentAccessToken();
        $currentTokenId = ($currentToken !== null && isset($currentToken->id)) ? $currentToken->id : null;

        $user->tokens()
            ->when($currentTokenId !== null, fn ($query) => $query->where('id', '!=', $currentTokenId))
            ->delete();

        return response()->json([
            'message' => 'Password updated.',
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->password === null || ! Hash::check((string) $validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => app()->getLocale() === 'bn'
                    ? 'বর্তমান পাসওয়ার্ডটি সঠিক নয়।'
                    : 'The provided password does not match your current password.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make((string) $validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Revoke all Sanctum API tokens on password change for security parity with reset.
        $user->tokens()->delete();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'account.password_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => ['password_changed' => false],
            'after' => ['password_changed' => true],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('status', app()->getLocale() === 'bn' ? 'পাসওয়ার্ড হালনাগাদ হয়েছে।' : 'Password updated.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $prefs = [
            'email_orders' => $request->boolean('email_orders'),
            'email_new_books' => $request->boolean('email_new_books'),
            'in_app_alerts' => $request->boolean('in_app_alerts'),
        ];

        $user->forceFill([
            'notification_preferences' => $prefs,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'account.notification_preferences_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => null,
            'after' => $prefs,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('status', app()->getLocale() === 'bn' ? 'নোটিফিকেশন পছন্দ সংরক্ষিত হয়েছে।' : 'Notification preferences saved.');
    }
}
