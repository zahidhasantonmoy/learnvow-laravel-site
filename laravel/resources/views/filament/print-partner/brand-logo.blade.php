@php
    $user = auth()->user();
@endphp
<div class="lv-brand">
    <span class="lv-brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3.5 6.25L11.25 4.25V18.75L3.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.92"/>
            <path d="M20.5 6.25L12.75 4.25V18.75L20.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.62"/>
            <path d="M12 4.25V19.25" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </span>
    <span class="lv-brand-name">{{ __('print_partner.brand_name') }}</span>
    @if ($user instanceof \App\Models\User)
        <span class="lv-role-pill lv-role-pill--admin">{{ __('print_partner.badge') }}</span>
    @endif
</div>
