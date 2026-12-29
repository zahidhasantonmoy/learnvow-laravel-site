@php
    use App\Support\BnNumeral;

    $sharePctLabel = BnNumeral::convert((string) ($sharePct ?? 80));
@endphp
<x-filament-panels::page>
    <div class="lv-page">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.pool.subtitle') }}</p>
        </div>

        <div class="lv-grid-4">
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.pool.period') }}</p>
                <p class="lv-kpi-val">{{ $periodLabel }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.pool.active_subscribers') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::convert(number_format($activeSubscribers)) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.pool.author_pool', ['pct' => $sharePctLabel]) }}</p>
                <p class="lv-kpi-val lv-kpi-val--primary">{{ BnNumeral::formatMoney((int) $authorPoolPoisha) }}</p>
                <p class="lv-xs">{{ __('admin.pool.gross_label') }} {{ BnNumeral::formatMoney((int) $monthlyGrossPoisha) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.pool.qualified_reads') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::convert(number_format($qualifiedReads)) }}</p>
            </div>
        </div>

        <section class="lv-card">
            <h2 class="lv-h2">{{ __('admin.pool.recent_heading') }}</h2>
            <p class="lv-muted">{{ __('admin.pool.recent_desc', ['pct' => $sharePctLabel]) }}</p>

            @if ($recentDistributions->isEmpty())
                <p class="lv-empty">{{ __('admin.pool.empty') }}</p>
            @else
                <div class="lv-table-wrap">
                    <table class="lv-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.pool.col_author') }}</th>
                                <th>{{ __('admin.pool.col_book') }}</th>
                                <th>{{ __('admin.pool.col_net_share') }}</th>
                                <th>{{ __('admin.pool.col_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentDistributions as $row)
                                <tr>
                                    <td style="font-weight:600;">{{ $row->author?->pen_name ?? '—' }}</td>
                                    <td>{{ $row->book?->title ?? '—' }}</td>
                                    <td class="lv-accent">{{ BnNumeral::formatMoney((int) $row->net_poisha) }}</td>
                                    <td class="lv-xs" style="margin:0;">{{ $row->created_at ? BnNumeral::convert($row->created_at->format('d M Y')) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
