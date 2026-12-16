@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.backups.subtitle') }}
            </p>
        </div>

        @if ($backupStale)
            <div class="rounded-[14px] border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>{{ __('admin.backups.overdue_banner') }}</strong>
                <p class="mt-1 text-xs opacity-90">
                    @if ($hoursSinceLast === null)
                        <code>php artisan backup:run</code>
                    @else
                        {{ BnNumeral::convert($hoursSinceLast) }}h (&gt;24h)
                    @endif
                </p>
            </div>
        @else
            <div class="rounded-[14px] border border-teal-300 bg-[#E6F3F7] px-5 py-4 text-sm text-[#083344] dark:border-teal-700/70 dark:bg-[#103A48] dark:text-[#ECF2F8]">
                <strong>{{ __('admin.backups.healthy_banner') }}</strong>
            </div>
        @endif

        <section class="space-y-3 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                        {{ __('admin.backups.title') }}
                    </h2>
                    <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                        <code class="lv-mono text-xs">{{ $backupName }}</code> ·
                        <code class="lv-mono text-xs">{{ implode(', ', $disks) }}</code> ·
                        {{ BnNumeral::convert($retentionDays) }}d
                    </p>
                </div>
                <x-filament::button wire:click="recordBackupCheck" color="primary" class="min-h-[44px]">
                    {{ __('admin.backups.record_restore') }}
                </x-filament::button>
            </div>
            <p class="text-xs text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.common.audit_notice') }}
            </p>
        </section>

        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.backups.archives_heading') }}
            </h2>
            @if ($archives === [])
                <p class="mt-3 rounded-xl border border-dashed border-[#DCE4EC] bg-[#F6F8FA] p-4 text-sm text-[#526071] dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#93A6B8]">
                    {{ __('admin.backups.empty') }}
                </p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[540px] text-left text-sm">
                        <thead class="border-b border-[#DCE4EC] text-xs uppercase text-[#526071] dark:border-[#22303D] dark:text-[#93A6B8]">
                            <tr>
                                <th class="py-2.5 pr-4">{{ __('admin.backups.col_disk') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.backups.col_filename') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.backups.col_size') }}</th>
                                <th class="py-2.5">{{ __('admin.backups.col_created') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCE4EC] dark:divide-[#22303D]">
                            @foreach ($archives as $archive)
                                <tr>
                                    <td class="py-2.5 pr-4">
                                        <span class="rounded-full bg-[#E6F3F7] px-2.5 py-0.5 text-xs font-semibold text-[#083344] dark:bg-[#103A48] dark:text-[#56C2DE]">
                                            {{ $archive['disk'] }}
                                        </span>
                                    </td>
                                    <td class="lv-mono py-2.5 pr-4 text-xs text-[#111827] dark:text-[#ECF2F8]">{{ $archive['path'] }}</td>
                                    <td class="py-2.5 pr-4 text-xs text-[#526071] dark:text-[#93A6B8]">{{ BnNumeral::convert($archive['size_kb']) }} KB</td>
                                    <td class="lv-mono py-2.5 text-xs text-[#526071] dark:text-[#93A6B8]">{{ $archive['last_modified'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
