@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="lv-page">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.backups.subtitle') }}</p>
        </div>

        @if ($backupStale)
            <div class="lv-banner lv-banner--danger">
                <strong>{{ __('admin.backups.overdue_banner') }}</strong>
                <div style="margin-top:0.25rem;font-size:0.75rem;">
                    @if ($hoursSinceLast === null)
                        <code class="lv-mono">php artisan backup:run</code>
                    @else
                        {{ __('admin.backups.hours_overdue', ['hours' => BnNumeral::convert($hoursSinceLast)]) }}
                    @endif
                </div>
            </div>
        @else
            <div class="lv-banner lv-banner--success">
                <strong>{{ __('admin.backups.healthy_banner') }}</strong>
            </div>
        @endif

        <section class="lv-card">
            <div class="lv-row-between">
                <div>
                    <h2 class="lv-h2">{{ __('admin.backups.card_heading') }}</h2>
                    <p class="lv-muted">
                        <code class="lv-mono">{{ $backupName }}</code> ·
                        <code class="lv-mono">{{ implode(', ', $disks) }}</code> ·
                        {{ __('admin.backups.retention_days', ['days' => BnNumeral::convert($retentionDays)]) }}
                    </p>
                </div>
                <x-filament::button wire:click="recordBackupCheck" color="primary">
                    {{ __('admin.backups.record_restore') }}
                </x-filament::button>
            </div>
        </section>

        <section class="lv-card">
            <h2 class="lv-h2">{{ __('admin.backups.archives_heading') }}</h2>
            @if ($archives === [])
                <p class="lv-empty">{{ __('admin.backups.empty') }}</p>
            @else
                <div class="lv-table-wrap">
                    <table class="lv-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.backups.col_disk') }}</th>
                                <th>{{ __('admin.backups.col_filename') }}</th>
                                <th>{{ __('admin.backups.col_size') }}</th>
                                <th>{{ __('admin.backups.col_created') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($archives as $archive)
                                <tr>
                                    <td><span class="lv-pill lv-pill--teal">{{ $archive['disk'] }}</span></td>
                                    <td class="lv-mono" style="font-size:0.75rem;">{{ $archive['path'] }}</td>
                                    <td class="lv-xs" style="margin:0;">{{ __('admin.backups.kb_unit', ['size' => BnNumeral::convert($archive['size_kb'])]) }}</td>
                                    <td class="lv-mono lv-xs" style="margin:0;">{{ BnNumeral::convert($archive['last_modified']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
