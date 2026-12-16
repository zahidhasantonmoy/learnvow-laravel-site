@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="mx-auto max-w-[880px] space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.protection.subtitle') }}
            </p>
            <div class="mt-3">
                <span class="inline-flex items-center rounded-full bg-[#E6F3F7] px-3 py-1 text-xs font-semibold text-[#083344] dark:bg-[#103A48] dark:text-[#56C2DE]">
                    {{ __('admin.protection.drm_free_badge') }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.nav.devices') }}
                </p>
                <p class="mt-1.5 text-2xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ BnNumeral::convert(number_format($activeDevicesCount)) }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.common.revoked') }}
                </p>
                <p class="mt-1.5 text-2xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ BnNumeral::convert(number_format($revokedDevicesCount)) }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.protection.section_health') }}
                </p>
                <p class="mt-1.5 text-sm font-semibold text-[#0F5C73] dark:text-[#56C2DE]">
                    R2 Private · Signed URL · CSP ✓
                </p>
            </div>
        </div>

        <form wire:submit="save" class="space-y-5 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <div>
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.protection.section_limits') }}
                </h2>
                <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.protection.section_limits_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="max_active_devices" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                        {{ __('admin.protection.max_devices') }}
                    </label>
                    <input id="max_active_devices" type="number" min="1" max="10" wire:model="max_active_devices" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                </div>
                <div>
                    <label for="signed_url_ttl_minutes" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                        {{ __('admin.protection.signed_ttl') }}
                    </label>
                    <input id="signed_url_ttl_minutes" type="number" min="5" max="60" wire:model="signed_url_ttl_minutes" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                </div>
            </div>

            <div class="border-t border-[#DCE4EC] pt-4 dark:border-[#22303D]">
                <h3 class="text-sm font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.protection.section_watermark') }}
                </h3>
                <label class="mt-2.5 flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    <input type="checkbox" wire:model="social_drm_watermark_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                    <span>{{ __('admin.protection.watermark_enabled') }}</span>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#DCE4EC] pt-4 dark:border-[#22303D]">
                <span class="text-xs text-[#526071] dark:text-[#93A6B8]">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary" class="min-h-[44px]">
                    {{ __('admin.protection.save_btn') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
