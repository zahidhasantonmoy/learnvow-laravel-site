<x-filament-panels::page>
    <div class="mx-auto max-w-[960px] space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.ai_geo.subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="rounded-[14px] border border-teal-300 bg-[#E6F3F7] p-5 dark:border-teal-700/70 dark:bg-[#103A48]">
                <h2 class="text-sm font-semibold text-[#083344] dark:text-[#ECF2F8]">
                    {{ __('admin.ai_geo.answer_crawlers_title') }}
                </h2>
                <p class="mt-1.5 text-xs text-[#083344]/85 dark:text-[#93A6B8]">
                    {{ __('admin.ai_geo.answer_crawlers_desc') }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-sm font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.ai_geo.training_crawlers_title') }}
                </h2>
                <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.ai_geo.training_crawlers_desc') }}
                </p>
            </div>
        </div>

        <form wire:submit="save" class="space-y-4 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.ai_geo.title') }}
            </h2>

            <div class="space-y-2">
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    <input type="checkbox" wire:model="llms_txt_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                    <span>
                        <code class="lv-mono text-xs">/llms.txt</code>
                        (<a href="{{ $llmsTxtUrl }}" target="_blank" class="text-[#0F5C73] underline dark:text-[#56C2DE]">{{ $llmsTxtUrl }}</a>)
                    </span>
                </label>

                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    <input type="checkbox" wire:model="author_ai_optout_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                    <span>Author Studio AI Opt-Out Toggle</span>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#DCE4EC] pt-4 dark:border-[#22303D]">
                <span class="text-xs text-[#526071] dark:text-[#93A6B8]">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary" class="min-h-[44px]">
                    {{ __('admin.ai_geo.save_btn') }}
                </x-filament::button>
            </div>
        </form>

        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                <code class="lv-mono text-sm">public/robots.txt</code>
            </h2>
            <pre class="lv-mono mt-3 overflow-auto rounded-xl border border-[#DCE4EC] bg-[#EDF2F6] p-4 text-xs text-[#111827] dark:border-[#22303D] dark:bg-[#0B1117] dark:text-[#ECF2F8]">{{ $robotsContent ?: 'robots.txt not found' }}</pre>
        </section>
    </div>
</x-filament-panels::page>
