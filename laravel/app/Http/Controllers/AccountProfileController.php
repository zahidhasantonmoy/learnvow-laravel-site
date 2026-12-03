<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_delete' => ['required', 'in:DELETE'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return back()->withErrors(['confirm_delete' => 'The sole Super Admin account cannot be self-deleted.']);
        }

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'account.self_deleted',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => ['status' => $user->status],
            'after' => ['status' => 'deleted'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $user->tokens()->delete();
        $user->devices()->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $user->forceFill([
            'name' => 'Deleted User #'.$user->id,
            'email' => null,
            'phone' => null,
            'google_id' => null,
            'status' => 'banned',
        ])->save();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account has been permanently deactivated and anonymized.');
    }
}
