<?php

namespace App\Filament\Pages;

use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnitEnum;

class BackupsPage extends Page
{
    protected static ?string $slug = 'backups';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-circle-stack';

    protected static string | UnitEnum | null $navigationGroup = 'Super Admin';

    protected static ?string $navigationLabel = 'Backups';

    protected static ?string $title = 'Database & Storage Backups';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.backups';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function recordBackupCheck(): void
    {
        abort_unless(static::canAccess(), 403);

        app(AdminOperationsService::class)->recordAudit(
            action: 'backup.manual_check',
            subject: null,
            actor: auth()->user(),
            before: null,
            after: [
                'disks' => config('backup.backup.destination.disks', ['local']),
                'checked_at' => now()->toIso8601String(),
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title('Backup health check recorded in audit logs.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $disks = (array) config('backup.backup.destination.disks', ['local']);
        $backupName = (string) config('backup.backup.name', config('app.name', 'LearnVow'));
        $archives = [];

        foreach ($disks as $diskName) {
            try {
                $disk = Storage::disk((string) $diskName);
                $files = $disk->exists($backupName) ? $disk->files($backupName) : [];
                foreach ($files as $file) {
                    if (str_ends_with(strtolower($file), '.zip')) {
                        $archives[] = [
                            'disk' => (string) $diskName,
                            'path' => $file,
                            'size_kb' => round($disk->size($file) / 1024, 1),
                            'last_modified' => date('Y-m-d H:i:s', $disk->lastModified($file)),
                        ];
                    }
                }
            } catch (Throwable) {
                // Disk may not be configured in local/test environments.
            }
        }

        return [
            'disks' => $disks,
            'backupName' => $backupName,
            'archives' => $archives,
            'retentionDays' => (int) config('backup.cleanup.default_strategy.keep_all_backups_for_days', 7),
        ];
    }
}
