<x-filament-panels::page>
    <div class="space-y-6">
        @if ($backupStale)
            <div style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:12px 16px;border-radius:12px;font-size:13px;">
                <strong>Backup Freshness Alert:</strong>
                @if ($hoursSinceLast === null)
                    No backup archive detected yet. Run <code>php artisan backup:run</code> or verify your daily R2 backup cron.
                @else
                    Latest backup is <strong>{{ $hoursSinceLast }} hours old</strong> (&gt;24h). Please check your daily backup schedule.
                @endif
            </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Spatie Backup Configuration</h2>
                    <p class="text-sm text-gray-500">
                        Archive Name: <code>{{ $backupName }}</code> · Destinations: <code>{{ implode(', ', $disks) }}</code> · Retention: {{ $retentionDays }} days
                    </p>
                </div>
                <x-filament::button wire:click="recordBackupCheck" color="primary">
                    Log Backup Health Check
                </x-filament::button>
            </div>
            <p class="text-xs text-gray-500">Scheduled cron runs daily DB backup + weekly full backup to Cloudflare R2 (`php artisan backup:run`).</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Detected Backup Archives</h2>
            @if ($archives === [])
                <p class="mt-3 text-sm text-gray-500">No backup zip archives found on configured disks yet.</p>
            @else
                <ul class="mt-3 divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    @foreach ($archives as $archive)
                        <li class="py-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs">[{{ $archive['disk'] }}] {{ $archive['path'] }}</span>
                            <span class="text-xs text-gray-500">{{ $archive['size_kb'] }} KB · {{ $archive['last_modified'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</x-filament-panels::page>
