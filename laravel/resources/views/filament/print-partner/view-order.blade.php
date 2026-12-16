@php
    use App\Models\PrintOrder;
    use App\Support\BnNumeral;

    /** @var PrintOrder $order */
    $order = $this->getRecord();
    $steps = PrintOrder::PIPELINE_STATUSES;
    $currentIdx = array_search($order->status, $steps, true);
    $currentIdx = $currentIdx === false ? 0 : $currentIdx;
    $allowedOptions = $this->getAllowedStatusOptions();
    $isDelivered = $order->status === 'delivered';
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

        {{-- 5-Step Forward-Only Visual Pipeline --}}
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
            {{-- Left Column: Print Specs & Dispatch Label --}}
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
                            <p style="margin:0.25rem 0 0;text-transform:uppercase;font-weight:600;">{{ $order->payment_method ?: '—' }}</p>
                        </div>
                    </div>
                </section>

                <section class="lv-card">
                    <h2 class="lv-h2">{{ __('print_partner.detail.dispatch_heading') }}</h2>
                    <p class="lv-xs">{{ __('print_partner.detail.dispatch_privacy_note') }}</p>

                    <div class="lv-grid-2" style="margin-top:1rem;">
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.recipient') }}</p>
                            <p style="margin:0.25rem 0 0;font-weight:600;">{{ $order->shipping_name ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.phone') }}</p>
                            <p class="lv-mono" style="margin:0.25rem 0 0;font-weight:600;">{{ $order->shipping_phone ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="lv-kpi-label">{{ __('print_partner.detail.city') }}</p>
                            <p style="margin:0.25rem 0 0;">{{ $order->shipping_city ?: '—' }}</p>
                        </div>
                        <div class="lv-span-2">
                            <p class="lv-kpi-label">{{ __('print_partner.detail.address') }}</p>
                            <p style="margin:0.25rem 0 0;">{{ $order->shipping_address ?: '—' }}</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Column: Forward-Only Status & Tracking Form --}}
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
                    </div>

                    <div>
                        <label for="order_courier" class="lv-label">{{ __('print_partner.cols.courier') }}</label>
                        <input id="order_courier" type="text" wire:model="courier" placeholder="{{ __('print_partner.detail.courier_placeholder') }}" class="lv-input" @disabled($isDelivered)>
                    </div>

                    <div>
                        <label for="order_tracking" class="lv-label">{{ __('print_partner.cols.tracking_number') }}</label>
                        <input id="order_tracking" type="text" wire:model="tracking_number" placeholder="{{ __('print_partner.detail.tracking_placeholder') }}" class="lv-input lv-mono" @disabled($isDelivered)>
                    </div>

                    <div>
                        <label for="order_notes" class="lv-label">{{ __('print_partner.notes_label') }}</label>
                        <textarea id="order_notes" rows="3" wire:model="tracking_notes" class="lv-input" style="min-height:84px;" @disabled($isDelivered)></textarea>
                    </div>

                    @if (! $isDelivered)
                        <x-filament::button type="submit" color="primary" style="width:100%;">
                            {{ __('print_partner.detail.save_btn') }}
                        </x-filament::button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
