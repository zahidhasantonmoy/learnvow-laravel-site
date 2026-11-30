<?php

namespace App\Services;

use App\Exceptions\AccountBlockedException;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthorApplicationService
{
    /**
     * Submit or re-submit a Reader's application to become an Author.
     * While pending, the user keeps full Reader access & library, but does NOT get the `author` role yet.
     *
     * @param  array{pen_name: string, pen_name_en?: ?string, bio: string, bkash_number: string, nid_number?: ?string, type?: string}  $data
     */
    public function apply(
        User $reader,
        array $data,
        ?UploadedFile $idDocument = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Author {
        if ($reader->isBlocked()) {
            throw new AccountBlockedException($reader->status);
        }

        $existing = $reader->author;
        if ($existing !== null && in_array($existing->status, ['pending', 'approved'], true)) {
            throw ValidationException::withMessages([
                'pen_name' => [__('auth.author_application_exists')],
            ]);
        }

        return DB::transaction(function () use ($reader, $existing, $data, $idDocument, $ip, $userAgent): Author {
            $documentDisk = 'r2';
            $documentPath = $existing?->id_document_path;

            if ($idDocument !== null) {
                $extension = strtolower($idDocument->getClientOriginalExtension() ?: $idDocument->extension() ?: 'bin');
                $filename = Str::uuid()->toString().'.'.$extension;
                $documentPath = Storage::disk($documentDisk)->putFileAs(
                    "author-kyc/{$reader->id}",
                    $idDocument,
                    $filename
                );
            }

            $baseSlug = Str::slug($data['pen_name_en'] ?? $data['pen_name']) ?: 'author';
            $slug = $existing?->slug ?? $this->uniqueSlug($baseSlug);

            $attributes = [
                'user_id' => $reader->id,
                'pen_name' => trim($data['pen_name']),
                'pen_name_en' => isset($data['pen_name_en']) && trim((string) $data['pen_name_en']) !== '' ? trim((string) $data['pen_name_en']) : null,
                'slug' => $slug,
                'bio' => trim($data['bio']),
                'type' => in_array($data['type'] ?? 'author', ['author', 'publisher'], true) ? ($data['type'] ?? 'author') : 'author',
                'status' => 'pending',
                'revenue_share_pct' => config('learnvow.money.author_share_pct', 80),
                'bkash_number' => trim($data['bkash_number']),
                'nid_number' => isset($data['nid_number']) && trim((string) $data['nid_number']) !== '' ? trim((string) $data['nid_number']) : $existing?->nid_number,
                'id_document_disk' => $documentDisk,
                'id_document_path' => $documentPath,
                'approved_by' => null,
                'approved_at' => null,
                'rejection_reason' => null,
            ];

            $author = $existing !== null
                ? tap($existing)->update($attributes)
                : Author::query()->create($attributes);

            AuditLog::query()->create([
                'actor_id' => $reader->id,
                'action' => 'author.applied',
                'subject_type' => Author::class,
                'subject_id' => $author->id,
                'before' => $existing ? ['status' => $existing->getOriginal('status')] : null,
                'after' => ['status' => 'pending', 'pen_name' => $author->pen_name],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'created_at' => now(),
            ]);

            return $author->fresh();
        });
    }

    /**
     * Admin or Super Admin approves an author application, attaching the `author` role
     * as an ADD-ON on the SAME Reader account (preserving account, library, and plan).
     */
    public function approve(Author $author, User $approver, ?string $ip = null, ?string $userAgent = null): Author
    {
        if (! $approver->can('approve', $author)) {
            throw new AuthorizationException('You are not authorized to approve author applications.');
        }

        return DB::transaction(function () use ($author, $approver, $ip, $userAgent): Author {
            $before = ['status' => $author->status, 'roles' => $author->user->getRoleNames()->values()->all()];

            $author->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);

            // Attach `author` as an ADD-ON role on the exact same Reader account.
            $user = $author->user;
            if (! $user->hasRole('reader')) {
                $user->assignRole('reader');
            }
            if (! $user->hasRole('author')) {
                $user->assignRole('author');
            }

            AuditLog::query()->create([
                'actor_id' => $approver->id,
                'action' => 'author.approved',
                'subject_type' => Author::class,
                'subject_id' => $author->id,
                'before' => $before,
                'after' => [
                    'status' => 'approved',
                    'roles' => $user->fresh()->getRoleNames()->values()->all(),
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'created_at' => now(),
            ]);

            return $author->fresh();
        });
    }

    public function reject(Author $author, User $reviewer, string $reason, ?string $ip = null, ?string $userAgent = null): Author
    {
        if (! $reviewer->can('approve', $author)) {
            throw new AuthorizationException('You are not authorized to reject author applications.');
        }

        return DB::transaction(function () use ($author, $reviewer, $reason, $ip, $userAgent): Author {
            $before = ['status' => $author->status];

            $author->update([
                'status' => 'rejected',
                'approved_by' => null,
                'approved_at' => null,
                'rejection_reason' => trim($reason),
            ]);

            $author->user->removeRole('author');

            AuditLog::query()->create([
                'actor_id' => $reviewer->id,
                'action' => 'author.rejected',
                'subject_type' => Author::class,
                'subject_id' => $author->id,
                'before' => $before,
                'after' => ['status' => 'rejected', 'rejection_reason' => trim($reason)],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'created_at' => now(),
            ]);

            return $author->fresh();
        });
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;
        $counter = 2;

        while (Author::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
