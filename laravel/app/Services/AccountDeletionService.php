<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class AccountDeletionService
{
    public function delete(User $user, ?string $ip = null, ?string $userAgent = null): void
    {
        if ($user->isSuperAdmin()) {
            throw new AuthorizationException('The sole Super Admin account cannot be self-deleted.');
        }

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'account.self_deleted',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => ['status' => $user->status],
            'after' => ['status' => 'deleted'],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        $user->tokens()->delete();

        $user->devices()->whereNull('revoked_at')->update([
            'revoked_at' => now(),
            'fcm_token' => null,
            'fcm_token_updated_at' => null,
        ]);

        $user->forceFill([
            'name' => 'Deleted User #'.$user->id,
            'email' => null,
            'phone' => null,
            'google_id' => null,
            'status' => 'banned',
            'remember_token' => null,
        ])->save();
    }
}
