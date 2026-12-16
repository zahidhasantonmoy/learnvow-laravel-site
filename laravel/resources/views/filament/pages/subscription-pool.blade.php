@php
    use App\Support\BnNumeral;

    $sharePctLabel = BnNumeral::convert('80');
@endphp
<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.pool.subtitle') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.pool.period') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ $periodLabel }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.pool.active_subscribers') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ BnNumeral::convert(number_format($activeSubscribers)) }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.pool.author_pool', ['pct' => $sharePctLabel]) }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#0F5C73] dark:text-[#56C2DE]">
                    {{ BnNumeral::formatMoney((int) $authorPoolPoisha) }}
                </p>
                <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.pool.gross_label') }} {{ BnNumeral::formatMoney((int) $monthlyGrossPoisha) }}
                </p>
            </div>
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.pool.qualified_reads') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ BnNumeral::convert(number_format($qualifiedReads)) }}
                </p>
            </div>
        </div>

        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.pool.recent_heading') }}
            </h2>
            <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.pool.recent_desc', ['pct' => $sharePctLabel]) }}
            </p>

            @if ($recentDistributions->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-[#DCE4EC] bg-[#F6F8FA] p-4 text-sm text-[#526071] dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#93A6B8]">
                    {{ __('admin.pool.empty') }}
                </p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[540px] text-left text-sm">
                        <thead class="border-b border-[#DCE4EC] text-xs uppercase text-[#526071] dark:border-[#22303D] dark:text-[#93A6B8]">
                            <tr>
                                <th class="py-2.5 pr-4">{{ __('admin.pool.col_author') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.pool.col_book') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.pool.col_net_share') }}</th>
                                <th class="py-2.5">{{ __('admin.pool.col_date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCE4EC] dark:divide-[#22303D]">
                            @foreach ($recentDistributions as $row)
                                <tr>
                                    <td class="py-2.5 pr-4 font-medium text-[#111827] dark:text-[#ECF2F8]">{{ $row->author?->pen_name ?? '—' }}</td>
                                    <td class="py-2.5 pr-4 text-[#526071] dark:text-[#93A6B8]">{{ $row->book?->title ?? '—' }}</td>
                                    <td class="py-2.5 pr-4 font-semibold text-[#0F5C73] dark:text-[#56C2DE]">{{ BnNumeral::formatMoney((int) $row->net_poisha) }}</td>
                                    <td class="py-2.5 text-xs text-[#526071] dark:text-[#93A6B8]">{{ $row->created_at?->format('d M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
