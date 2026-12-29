@php
    use App\Models\PrintOrder;
    use App\Support\BnNumeral;

    $order = $this->getRecord();
    $steps = PrintOrder::PIPELINE_STATUSES;
    $currentIdx = array_search($order->status, $steps, true);
    $currentIdx = $currentIdx === false ? 0 : $currentIdx;
    $allowedOptions = $this->getAllowedStatusOptions();
    $isDelivered = $order->status === 'delivered';
    $paymentKey = strtolower((string) ($order->payment_method ?? ''));
    $paymentLabel = $paymentKey !== '' ? __('print_partner.payment_methods.'.$paymentKey) : '—';
    if ($paymentKey !== '' && $paymentLabel === 'print_partner.payment_methods.'.$paymentKey) {
        $paymentLabel = strtoupper($paymentKey);
    }
@endphp
<x-filament-panels::page>
    <div class="lv-page">
        <div class="lv-card lv-card--compact lv-row-between">
            <div>
                <p class="lv-muted" style="margin-top:0;">{{ __('print_partner.detail.subtitle') }}</p>
            </div>
            <a href="{{ \App\Filament\PrintPartner\Resources\AssignedPrintOrderResource::getUrl() }}" class="lv-btn-pill lv-btn-pill--outline">
                ← {{ __('print_partner.back_to_queue') }}
            </a>
        </div>

        <section class="lv-card">
            <h2 class="lv-h2">{{ __('print_partner.detail.pipeline_heading') }}</h2>
            <p class="lv-xs">{{ __('print_partner.detail.forward_only_note') }}</p>

            <div class="lv-flex-wrap" style="margin-top:1rem;">
                @foreach ($steps as $idx => $stepKey)
                    @php
                        $done = $idx < $currentIdx || ($isDelivered && $idx === $currentIdx);
                        $active = $idx === $currentIdx && ! $isDelivered;
                    @endphp
                    <span class="lv-pill {{ $done || $active ? 'lv-pill--teal' : '' }}" style="{{ (! $done && ! $active) ? 'background:var(--lv-surface-mist);color:var(--lv-ink-muted);' : '' }} {{ $active ? 'border:1px solid var(--lv-primary);' : '' }}">
                        {{ BnNumeral::convert($idx + 1) }}. {{ __('print_partner.statuses.'.$stepKey) }} {{ $done ? '✓' : '' }}
                    </span>
                @endforeach
            </div>
        </section>

        <div class="lv-grid-2">
            <div class="lv-page">
                <section class="lv-card">
                    <h2 class="lv-h2">{{ __('print_partner.detail.specs_heading') }}</h2>
                    <div class="lv-grid-2" style="margin-top:1rem;">
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.cols.order_number') }}</p>
                            <p class="lv-mono" style="margin:0.25rem 0 0;font-weight:700;">{{ $order->order?->order_number ?? ('#'.$order->id) }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.cols.qty') }}</p>
                            <p style="margin:0.25rem 0 0;font-weight:700;">{{ BnNumeral::convert((int) $order->quantity) }}</p>
                        </div>
                        <div class="lv-span-2">
                            <p class="lv-kpi-label">{{ __('print_partner.cols.book') }}</p>
                            <p style="margin:0.25rem 0 0;font-weight:600;">{{ $order->book?->title ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.cols.settlement') }}</p>
                            <p class="lv-accent" style="margin:0.25rem 0 0;">{{ BnNumeral::formatMoney((int) $order->partner_cost_poisha) }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.cols.payment') }}</p>
                            <p style="margin:0.25rem 0 0;font-weight:600;">{{ $paymentLabel }}</p>
                        </div>
                        @if ($paymentKey === 'cod')
                            <div class="lv-span-2" style="padding:0.75rem 1rem;border-radius:0.75rem;background:var(--lv-surface-mist);border:1px solid var(--lv-primary);">
                                <p class="lv-kpi-label">{{ __('print_partner.detail.cod_collect_label') }}</p>
                                <p class="lv-accent lv-mono" style="margin:0.25rem 0 0;font-size:1.25rem;font-weight:800;">
                                    {{ BnNumeral::formatMoney((int) $order->total_poisha) }}
                                </p>
                            </div>
                        @endif
                    </div>
                </section>

                <section class="lv-card" id="lv-packing-slip">
                    <div class="lv-row-between" style="gap:0.75rem;flex-wrap:wrap;">
                        <h2 class="lv-h2">{{ __('print_partner.detail.dispatch_heading') }}</h2>
                        <button
                            type="button"
                            onclick="window.print()"
                            class="lv-btn-pill lv-btn-pill--outline lv-no-print"
                            style="cursor:pointer;"
                        >
                            {{ __('print_partner.detail.print_slip_btn') }}
                        </button>
                    </div>
                    <p class="lv-xs lv-no-print">{{ __('print_partner.detail.dispatch_privacy_note') }}</p>

                    <div class="lv-grid-2" style="margin-top:1rem;">
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.recipient') }}</p>
                            <p style="margin:0.25rem 0 0;font-weight:600;">{{ $order->shipping_name ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.phone') }}</p>
                            <p class="lv-mono" style="margin:0.25rem 0 0;font-weight:600;">{{ $order->shipping_phone ? BnNumeral::convert($order->shipping_phone) : '—' }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.city') }}</p>
                            <p style="margin:0.25rem 0 0;">{{ $order->shipping_city ?: '—' }}</p>
                        </div>
                        <div class="lv-span-2">
                            <p class="lv-kpi-label">{{ __('print_partner.detail.address') }}</p>
                            <p style="margin:0.25rem 0 0;">{{ $order->shipping_address ?: '—' }}</p>
                        </div>
                        <div class="lv-span-2" style="border-top:1px dashed var(--lv-border);padding-top:0.75rem;">
                            <p class="lv-kpi-label">{{ __('print_partner.detail.slip_summary_label') }}</p>
                            <p style="margin:0.25rem 0 0;font-size:0.875rem;">
                                {{ $order->order?->order_number ?? ('#'.$order->id) }} · {{ $order->book?->title ?? '—' }} × {{ BnNumeral::convert((int) $order->quantity) }}
                                @if ($paymentKey === 'cod')
                                    · <strong>{{ __('print_partner.detail.cod_collect_label') }}: {{ BnNumeral::formatMoney((int) $order->total_poisha) }}</strong>
                                @else
                                    · <strong>{{ __('print_partner.detail.prepaid_badge') }}</strong>
                                @endif
                            </p>
                        </div>
                    </div>
                </section>
                <style>
                    @media print {
                        body * { visibility: hidden !important; }
                        #lv-packing-slip, #lv-packing-slip * { visibility: visible !important; }
                        #lv-packing-slip { position: fixed; inset: 0; width: 100%; border: 2px solid #000 !important; box-shadow: none !important; background: #fff !important; }
                        .lv-no-print { display: none !important; }
                    }
                </style>
            </div>

            <form wire:submit="savePipeline" class="lv-card" style="align-self:start;">
                <h2 class="lv-h2">{{ __('print_partner.detail.action_heading') }}</h2>

                @if ($isDelivered)
                    <div class="lv-banner lv-banner--success" style="margin-top:1rem;">
                        {{ __('print_partner.detail.delivered_locked') }}
                    </div>
                @endif

                <div class="lv-page" style="margin-top:1rem;gap:0.875rem;">
                    <div>
                        <label for="order_status" class="lv-label">{{ __('print_partner.pipeline_label') }}</label>
                        <select id="order_status" wire:model="status" class="lv-select" @disabled($isDelivered)>
                            @foreach ($allowedOptions as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="order_courier" class="lv-label">{{ __('print_partner.cols.courier') }}</label>
                        <input id="order_courier" type="text" wire:model="courier" placeholder="{{ __('print_partner.detail.courier_placeholder') }}" class="lv-input" @disabled($isDelivered)>
                        @error('courier')
                            <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="order_tracking" class="lv-label">{{ __('print_partner.cols.tracking_number') }}</label>
                        <input id="order_tracking" type="text" wire:model="tracking_number" placeholder="{{ __('print_partner.detail.tracking_placeholder') }}" class="lv-input lv-mono" @disabled($isDelivered)>
                        @error('tracking_number')
                            <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="order_notes" class="lv-label">{{ __('print_partner.notes_label') }}</label>
                        <textarea id="order_notes" rows="3" wire:model="tracking_notes" class="lv-input" style="min-height:84px;" @disabled($isDelivered)></textarea>
                        @error('tracking_notes')
                            <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                        @enderror
                    </div>

                    @if (! $isDelivered)
                        <x-filament::button type="submit" color="primary" style="width:100%;min-height:44px;">
                            {{ __('print_partner.detail.save_btn') }}
                        </x-filament::button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
