<x-filament-panels::page>
    <div class="mx-auto max-w-[760px] space-y-6" x-data="{ copied: false }">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.maintenance.subtitle') }}
            </p>
        </div>

        <div class="rounded-[14px] border p-5 {{ $isDown ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-800/70 dark:bg-red-950/40 dark:text-red-200' : 'border-teal-300 bg-[#E6F3F7] text-[#083344] dark:border-teal-700/70 dark:bg-[#103A48] dark:text-[#ECF2F8]' }}">
            <p class="text-sm font-semibold">
                {{ __('admin.common.status') }}:
                <span class="uppercase">{{ $isDown ? __('admin.maintenance.status_active') : __('admin.maintenance.status_live') }}</span>
            </p>
            <p class="mt-1 text-xs opacity-85">
                {{ __('admin.maintenance.lockout_warning') }}
            </p>
        </div>

        <section class="space-y-5 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <div>
                <label for="bypass_secret" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.maintenance.bypass_secret') }}
                </label>
                <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                    <input id="bypass_secret" type="text" wire:model="bypass_secret" class="lv-mono block min-h-[44px] flex-1 rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]">
                    <button
                        type="button"
                        x-on:click="navigator.clipboard?.writeText('{{ $bypassUrl }}'); copied = true; setTimeout(() => copied = false, 2500)"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-[#DCE4EC] bg-[#EDF2F6] px-4 py-2 text-xs font-semibold text-[#111827] transition hover:border-[#0F5C73] hover:text-[#0F5C73] dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]"
                    >
                        <span x-show="!copied">{{ __('admin.maintenance.copy_bypass') }}</span>
                        <span x-show="copied" x-cloak>{{ __('admin.common.copied') }} ✓</span>
                    </button>
                </div>
                <p class="mt-2 break-all text-xs text-[#526071] dark:text-[#93A6B8]">
                    <code class="lv-mono text-[#0F5C73] dark:text-[#56C2DE]">{{ $bypassUrl }}</code>
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#DCE4EC] pt-4 dark:border-[#22303D]">
                <span class="text-xs text-[#526071] dark:text-[#93A6B8]">{{ __('admin.common.audit_notice') }}</span>
                @if (! $isDown)
                    <x-filament::button wire:click="enableMaintenance" wire:confirm="{{ __('admin.maintenance.lockout_warning') }}" color="danger" class="min-h-[44px]">
                        {{ __('admin.maintenance.enable_btn') }}
                    </x-filament::button>
                @else
                    <x-filament::button wire:click="disableMaintenance" color="primary" class="min-h-[44px]">
                        {{ __('admin.maintenance.disable_btn') }}
                    </x-filament::button>
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>
