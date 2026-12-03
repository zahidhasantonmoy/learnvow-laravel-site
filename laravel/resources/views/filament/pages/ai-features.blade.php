<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">AI & GEO Policy Controls (Super Admin Only)</h2>
            <p class="text-sm text-gray-500">
                Answer crawlers (<code>OAI-SearchBot</code>, <code>PerplexityBot</code>, <code>ClaudeBot</code>, <code>Google-Extended</code>) are allowed on public book/sample pages; training-only crawlers (<code>GPTBot</code>, <code>CCBot</code>, <code>Bytespider</code>) are blocked.
            </p>

            <div class="space-y-2">
                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 cursor-pointer">
                    <input type="checkbox" wire:model="llms_txt_enabled" class="rounded border-gray-300">
                    <span>Serve public <code>/llms.txt</code> (<a href="{{ $llmsTxtUrl }}" target="_blank" class="underline text-emerald-700">view live</a>)</span>
                </label>

                <label class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 cursor-pointer">
                    <input type="checkbox" wire:model="author_ai_optout_enabled" class="rounded border-gray-300">
                    <span>Enable Author Studio AI Opt-Out Toggle (Phase 2)</span>
                </label>
            </div>

            <div class="flex justify-end">
                <x-filament::button type="submit" color="primary">Save AI Policy</x-filament::button>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Active <code>public/robots.txt</code></h2>
            <pre class="mt-3 overflow-auto rounded-lg bg-gray-100 p-4 text-xs dark:bg-gray-800">{{ $robotsContent ?: 'robots.txt not found' }}</pre>
        </div>
    </div>
</x-filament-panels::page>
