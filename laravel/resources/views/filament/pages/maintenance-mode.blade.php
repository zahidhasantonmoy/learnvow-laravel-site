<x-filament-panels::page>
    <div class="lv-page lv-page--760" x-data="{ copied: false }">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.maintenance.subtitle') }}</p>
        </div>

        <div class="lv-banner {{ $isDown ? 'lv-banner--danger' : 'lv-banner--success' }}">
            <p style="margin:0;font-weight:600;">
                {{ __('admin.common.status') }}:
                <span style="text-transform:uppercase;">{{ $isDown ? __('admin.maintenance.status_active') : __('admin.maintenance.status_live') }}</span>
            </p>
            <p style="margin:0.35rem 0 0;font-size:0.75rem;opacity:0.9;">
                {{ __('admin.maintenance.lockout_warning') }}
            </p>
        </div>

        <section class="lv-card">
            <label for="bypass_secret" class="lv-label">{{ __('admin.maintenance.bypass_secret') }}</label>
            <div class="lv-flex-wrap" style="margin-top:0.375rem;">
                <input id="bypass_secret" type="text" wire:model="bypass_secret" class="lv-input lv-mono" style="flex:1;min-width:220px;">
                <button
                    type="button"
                    x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($bypassUrl) }}); copied = true; setTimeout(() => copied = false, 2500)"
                    class="lv-btn-pill lv-btn-pill--outline"
                >
                    <span x-show="!copied">{{ __('admin.maintenance.copy_bypass') }}</span>
                    <span x-show="copied" x-cloak>{{ __('admin.common.copied') }} ✓</span>
                </button>
            </div>
            <p class="lv-xs" style="word-break:break-all;">
                <code class="lv-mono lv-accent">{{ $bypassUrl }}</code>
            </p>

            <div style="margin-top:1rem;">
                <label for="maintenance_message" class="lv-label">Downtime Message (EN)</label>
                <textarea id="maintenance_message" rows="2" wire:model="maintenance_message" class="lv-input" maxlength="500" style="width:100%;margin-top:0.35rem;"></textarea>
            </div>

            <div style="margin-top:0.875rem;">
                <label for="maintenance_message_bn" class="lv-label">রক্ষণাবেক্ষণ বার্তা (BN)</label>
                <textarea id="maintenance_message_bn" rows="2" wire:model="maintenance_message_bn" class="lv-input" maxlength="500" style="width:100%;margin-top:0.35rem;"></textarea>
            </div>

            <div class="lv-divider lv-row-between">
                <span class="lv-xs" style="margin:0;">{{ __('admin.common.audit_notice') }}</span>
                @if (! $isDown)
                    <x-filament::button wire:click="enableMaintenance" wire:confirm="{{ __('admin.maintenance.lockout_warning') }}" color="danger">
                        {{ __('admin.maintenance.enable_btn') }}
                    </x-filament::button>
                @else
                    <x-filament::button wire:click="disableMaintenance" color="primary">
                        {{ __('admin.maintenance.disable_btn') }}
                    </x-filament::button>
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>
