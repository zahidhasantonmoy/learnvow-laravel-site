<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\ReadingCircle;
use App\Models\ReadingCircleMember;
use App\Models\ReadingCirclePost;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReadingCircleService
{
    public function createCircle(
        User $owner,
        string $name,
        ?Book $book = null,
        ?string $description = null,
        bool $isPublic = true,
        ?string $ip = null,
        ?string $userAgent = null,
    ): ReadingCircle {
        if ($owner->isBlocked()) {
            throw new AuthorizationException('Account is blocked.');
        }

        $cleanName = trim($name);
        if ($cleanName === '') {
            throw ValidationException::withMessages(['name' => 'Circle name is required.']);
        }

        return DB::transaction(function () use ($owner, $cleanName, $book, $description, $isPublic, $ip, $userAgent): ReadingCircle {
            $slug = (Str::slug($cleanName) ?: 'circle').'-'.strtolower(Str::random(5));

            $circle = ReadingCircle::query()->create([
                'owner_id' => $owner->id,
                'book_id' => $book?->id,
                'name' => $cleanName,
                'slug' => $slug,
                'description' => $description !== null ? trim($description) : null,
                'is_public' => $isPublic,
                'status' => 'active',
            ]);

            ReadingCircleMember::query()->create([
                'reading_circle_id' => $circle->id,
                'user_id' => $owner->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            AuditLog::query()->create([
                'actor_id' => $owner->id,
                'action' => 'reading_circle.created',
                'subject_type' => ReadingCircle::class,
                'subject_id' => $circle->id,
                'before' => null,
                'after' => [
                    'name' => $circle->name,
                    'slug' => $circle->slug,
                    'book_id' => $circle->book_id,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $circle->fresh(['owner', 'book', 'members']);
        });
    }

    public function canView(ReadingCircle $circle, ?User $user): bool
    {
        if ($circle->is_public) {
            return true;
        }

        if ($user === null || $user->isBlocked()) {
            return false;
        }

        if ($this->canModerate($circle, $user)) {
            return true;
        }

        return $circle->members()->where('user_id', $user->id)->exists();
    }

    public function joinCircle(ReadingCircle $circle, User $user): ReadingCircleMember
    {
        if ($user->isBlocked() || $circle->status !== 'active') {
            throw new AuthorizationException('Unable to join this reading circle.');
        }

        $alreadyMember = ReadingCircleMember::query()
            ->where('reading_circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $circle->is_public && ! $alreadyMember && ! $this->canModerate($circle, $user)) {
            throw new AuthorizationException('This reading circle is private.');
        }

        return ReadingCircleMember::query()->firstOrCreate(
            [
                'reading_circle_id' => $circle->id,
                'user_id' => $user->id,
            ],
            [
                'role' => $circle->owner_id === $user->id ? 'owner' : 'member',
                'joined_at' => now(),
            ]
        );
    }

    public function leaveCircle(ReadingCircle $circle, User $user): void
    {
        if ($circle->owner_id === $user->id) {
            throw ValidationException::withMessages([
                'circle' => 'The circle owner cannot leave their own circle.',
            ]);
        }

        ReadingCircleMember::query()
            ->where('reading_circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->delete();
    }

    public function postMessage(
        ReadingCircle $circle,
        User $user,
        string $body,
        ?int $parentId = null,
    ): ReadingCirclePost {
        if ($user->isBlocked() || $circle->status !== 'active') {
            throw new AuthorizationException('Cannot post in this circle.');
        }

        $isMember = ReadingCircleMember::query()
            ->where('reading_circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isMember) {
            throw new AuthorizationException('Join this reading circle before posting.');
        }

        $cleanBody = trim($body);
        if ($cleanBody === '') {
            throw ValidationException::withMessages(['body' => 'Post body is required.']);
        }

        if ($parentId !== null) {
            $parentBelongs = ReadingCirclePost::query()
                ->whereKey($parentId)
                ->where('reading_circle_id', $circle->id)
                ->exists();

            if (! $parentBelongs) {
                throw ValidationException::withMessages(['parent_id' => 'Invalid parent post.']);
            }
        }

        return ReadingCirclePost::query()->create([
            'reading_circle_id' => $circle->id,
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'body' => $cleanBody,
            'status' => 'published',
        ])->load('user');
    }

    public function canModerate(ReadingCircle $circle, User $actor): bool
    {
        if ($actor->isBlocked()) {
            return false;
        }

        if ($actor->hasAnyRole(['support', 'admin', 'super-admin'])) {
            return true;
        }

        if ($circle->owner_id === $actor->id) {
            return true;
        }

        return ReadingCircleMember::query()
            ->where('reading_circle_id', $circle->id)
            ->where('user_id', $actor->id)
            ->whereIn('role', ['owner', 'moderator'])
            ->exists();
    }

    public function moderatePost(
        ReadingCirclePost $post,
        User $actor,
        string $status,
        ?string $reason = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): ReadingCirclePost {
        $post->loadMissing('circle');

        if (! $this->canModerate($post->circle, $actor)) {
            throw new AuthorizationException('You are not authorized to moderate posts in this circle.');
        }

        if (! in_array($status, ['published', 'hidden', 'removed'], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid moderation status.']);
        }

        $before = ['status' => $post->status];

        $post->forceFill([
            'status' => $status,
            'moderated_by' => $actor->id,
            'moderated_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => 'reading_circle_post.moderated',
            'subject_type' => ReadingCirclePost::class,
            'subject_id' => $post->id,
            'before' => $before,
            'after' => [
                'status' => $status,
                'circle_id' => $post->reading_circle_id,
                'reason' => $reason !== null ? trim($reason) : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $post->fresh(['user:id,name', 'moderator:id,name']);
    }

    public function moderateCircle(
        ReadingCircle $circle,
        User $actor,
        string $status,
        ?string $reason = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): ReadingCircle {
        if (! $this->canModerate($circle, $actor)) {
            throw new AuthorizationException('You are not authorized to moderate this reading circle.');
        }

        if (! in_array($status, ['active', 'hidden', 'archived'], true)) {
            throw ValidationException::withMessages(['status' => 'Invalid circle status.']);
        }

        $before = ['status' => $circle->status];
        $circle->forceFill(['status' => $status])->save();

        AuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => 'reading_circle.moderated',
            'subject_type' => ReadingCircle::class,
            'subject_id' => $circle->id,
            'before' => $before,
            'after' => [
                'status' => $status,
                'reason' => $reason !== null ? trim($reason) : null,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $circle->fresh();
    }
}
