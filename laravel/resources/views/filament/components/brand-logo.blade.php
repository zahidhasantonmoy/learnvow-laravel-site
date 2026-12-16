@php
    $user = auth()->user();
    $isSuperAdmin = $user instanceof \App\Models\User && $user->isSuperAdmin();
    $isAdmin = ! $isSuperAdmin && $user instanceof \App\Models\User && $user->hasRole('admin');
@endphp
<div class="lv-brand">
    <span class="lv-brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3.5 6.25L11.25 4.25V18.75L3.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.92"/>
            <path d="M20.5 6.25L12.75 4.25V18.75L20.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.62"/>
            <path d="M12 4.25V19.25" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </span>
    <span class="lv-brand-name">{{ __('admin.brand.name') }}</span>
    @if ($isSuperAdmin)
        <span class="lv-role-pill lv-role-pill--super">{{ __('admin.brand.super_admin_badge') }}</span>
    @elseif ($isAdmin)
        <span class="lv-role-pill lv-role-pill--admin">{{ __('admin.brand.admin_badge') }}</span>
    @elseif ($user instanceof \App\Models\User)
        <span class="lv-role-pill lv-role-pill--support">{{ __('admin.brand.support_badge') }}</span>
    @endif
</div>
