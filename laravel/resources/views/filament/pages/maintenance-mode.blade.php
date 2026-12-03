<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border {{ $isDown ? 'border-amber-300 bg-amber-50 dark:border-amber-700 dark:bg-amber-950/30' : 'border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950/30' }} p-5">
            <p class="text-sm font-semibold">
                Current Status:
                <span class="uppercase">{{ $isDown ? 'Maintenance Mode ACTIVE (503 for public)' : 'Live & Serving Traffic' }}</span>
            </p>
            <p class="mt-1 text-xs opacity-80">
                Maintenance mode always configures a secret bypass URL so Super Admin can return from the browser without SSH.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div>
                <label for="bypass_secret" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Bypass Secret Token (min 12 chars)</label>
                <input id="bypass_secret" type="text" wire:model="bypass_secret" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 font-mono text-sm dark:border-gray-700 dark:bg-gray-800">
                <p class="mt-1 text-xs text-gray-500">
                    Bookmark before enabling: <code class="font-mono text-emerald-700 dark:text-emerald-400">{{ $bypassUrl }}</code>
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                @if (! $isDown)
                    <x-filament::button wire:click="enableMaintenance" color="warning">
                        Enable Maintenance Mode (With Bypass)
                    </x-filament::button>
                @else
                    <x-filament::button wire:click="disableMaintenance" color="success">
                        Disable Maintenance Mode (Bring Site Live)
                    </x-filament::button>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
