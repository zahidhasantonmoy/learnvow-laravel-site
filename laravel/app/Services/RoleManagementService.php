<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleManagementService
{
    /**
     * Synchronize roles for a user while enforcing:
     * 1. Only Super Admin may manage roles / create or remove Admins.
     * 2. Exactly ONE super-admin account may exist at all times.
     *
     * @param  array<int, string>  $roleNames
     */
    public function syncUserRoles(
        User $target,
        array $roleNames,
        User $actor,
        ?string $ip = null,
        ?string $userAgent = null,
    ): User {
        if (! $actor->isSuperAdmin() || $actor->isBlocked()) {
            throw new AuthorizationException('Only the Super Admin can manage user roles.');
        }

        $roleNames = array_values(array_unique(array_filter($roleNames, 'is_string')));
        $wantsSuperAdmin = in_array('super-admin', $roleNames, true);
        $currentSuperAdmin = User::role('super-admin')->first();

        if ($wantsSuperAdmin && $currentSuperAdmin !== null && $currentSuperAdmin->id !== $target->id) {
            throw ValidationException::withMessages([
                'roles' => ['Exactly one Super Admin account is allowed in LearnVow.'],
            ]);
        }

        if (! $wantsSuperAdmin && $currentSuperAdmin !== null && $currentSuperAdmin->id === $target->id) {
            throw ValidationException::withMessages([
                'roles' => ['The Super Admin role cannot be removed from the sole Super Admin account.'],
            ]);
        }

        return DB::transaction(function () use ($target, $roleNames, $actor, $ip, $userAgent): User {
            $before = $target->getRoleNames()->values()->all();

            $target->syncRoles($roleNames);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'user.roles_updated',
                'subject_type' => User::class,
                'subject_id' => $target->id,
                'before' => ['roles' => $before],
                'after' => ['roles' => $target->fresh()->getRoleNames()->values()->all()],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'created_at' => now(),
            ]);

            return $target->fresh();
        });
    }
}
