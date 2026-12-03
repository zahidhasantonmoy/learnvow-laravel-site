<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Period</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $periodLabel }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Active Subscribers</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($activeSubscribers) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">80% Author Pool</p>
                <p class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-400">৳{{ number_format($authorPoolPoisha / 100, 2) }}</p>
                <p class="text-xs text-gray-500">Gross: ৳{{ number_format($monthlyGrossPoisha / 100, 2) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Qualified Reads (≥10m or ≥10%)</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($qualifiedReads) }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Recent Subscription Pool Distributions</h2>
            <p class="mt-1 text-sm text-gray-500">80% of net LearnVow Premium revenue is shared monthly by qualified reading time.</p>

            @if ($recentDistributions->isEmpty())
                <p class="mt-4 text-sm text-gray-500">No monthly subscription pool distributions recorded yet.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                            <tr>
                                <th class="py-2 pr-4">Author</th>
                                <th class="py-2 pr-4">Book</th>
                                <th class="py-2 pr-4">Net Share</th>
                                <th class="py-2">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($recentDistributions as $row)
                                <tr>
                                    <td class="py-2 pr-4 font-medium">{{ $row->author?->pen_name ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $row->book?->title ?? '—' }}</td>
                                    <td class="py-2 pr-4 font-semibold">৳{{ number_format(((int) $row->net_poisha) / 100, 2) }}</td>
                                    <td class="py-2 text-xs text-gray-500">{{ $row->created_at?->format('d M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
