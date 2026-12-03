<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Active Reader Devices</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($activeDevicesCount) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Revoked Devices</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($revokedDevicesCount) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Paid Chapter Delivery</p>
                <p class="mt-1 text-sm font-semibold text-emerald-700 dark:text-emerald-400">Authenticated R2 Signed Streaming</p>
            </div>
        </div>

        <form wire:submit="save" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Social-DRM & Device Limit Policy (Super Admin Only)</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="max_active_devices" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Max Active Devices per Reader</label>
                    <input id="max_active_devices" type="number" min="1" max="10" wire:model="max_active_devices" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>
                <div>
                    <label for="signed_url_ttl_minutes" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Signed Stream URL TTL (Minutes)</label>
                    <input id="signed_url_ttl_minutes" type="number" min="5" max="60" wire:model="signed_url_ttl_minutes" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 cursor-pointer">
                <input type="checkbox" wire:model="social_drm_watermark_enabled" class="rounded border-gray-300">
                <span>Enable Social-DRM Buyer Watermark (EPUB metadata + Ex-Libris + per-chapter footer)</span>
            </label>

            <div class="flex justify-end">
                <x-filament::button type="submit" color="primary">Save Protection Policy</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
