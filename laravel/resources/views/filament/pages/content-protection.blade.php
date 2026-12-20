@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="lv-page lv-page--880">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.protection.subtitle') }}</p>
            <div style="margin-top:0.75rem;">
                <span class="lv-pill lv-pill--teal">{{ __('admin.protection.drm_free_badge') }}</span>
            </div>
        </div>

        <div class="lv-grid-3">
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.nav.devices') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::convert(number_format($activeDevicesCount)) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.common.revoked') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::convert(number_format($revokedDevicesCount)) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.protection.section_health') }}</p>
                <p class="lv-kpi-val lv-kpi-val--primary" style="font-size:0.95rem;">{{ __('admin.protection.health_ok') }}</p>
            </div>
        </div>

        <form wire:submit="save" class="lv-card">
            <h2 class="lv-h2">{{ __('admin.protection.section_limits') }}</h2>
            <p class="lv-muted">{{ __('admin.protection.section_limits_desc') }}</p>

            <div class="lv-grid-2" style="margin-top:1.25rem;">
                <div>
                    <label for="max_active_devices" class="lv-label">{{ __('admin.protection.max_devices') }}</label>
                    <input id="max_active_devices" type="number" min="1" max="10" wire:model="max_active_devices" class="lv-input lv-mono" required>
                </div>
                <div>
                    <label for="signed_url_ttl_minutes" class="lv-label">{{ __('admin.protection.signed_ttl') }}</label>
                    <input id="signed_url_ttl_minutes" type="number" min="5" max="60" wire:model="signed_url_ttl_minutes" class="lv-input lv-mono" required>
                </div>
            </div>

            <div class="lv-divider">
                <h3 class="lv-h3">{{ __('admin.protection.section_watermark') }}</h3>
                <label class="lv-check" style="margin-top:0.5rem;">
                    <input type="checkbox" wire:model="social_drm_watermark_enabled">
                    <span>{{ __('admin.protection.watermark_enabled') }}</span>
                </label>
            </div>

            <div class="lv-divider lv-row-between">
                <span class="lv-xs" style="margin:0;">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary">
                    {{ __('admin.protection.save_btn') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
