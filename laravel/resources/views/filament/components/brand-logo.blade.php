@php
    $user = auth()->user();
    $isSuperAdmin = $user instanceof \App\Models\User && $user->isSuperAdmin();
    $isAdmin = ! $isSuperAdmin && $user instanceof \App\Models\User && $user->hasRole('admin');
@endphp
<div class="inline-flex items-center gap-2.5">
    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F3F7] dark:bg-[#103A48]" aria-hidden="true">
        <svg class="h-5 w-5 text-[#0F5C73] dark:text-[#56C2DE]" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3.5 6.25L11.25 4.25V18.75L3.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.92"/>
            <path d="M20.5 6.25L12.75 4.25V18.75L20.5 20.5V6.25Z" fill="currentColor" fill-opacity="0.62"/>
            <path d="M12 4.25V19.25" stroke="#FFFFFF" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </span>
    <span class="flex flex-col leading-tight">
        <span class="inline-flex items-center gap-2">
            <span class="text-base font-semibold tracking-tight text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.brand.name') }}
            </span>
            @if ($isSuperAdmin)
                <span class="inline-flex items-center rounded-full bg-[#EEF0FC] px-2 py-0.5 text-[11px] font-semibold text-[#2A347A] dark:bg-[#222959] dark:text-[#9AA6F8]">
                    {{ __('admin.brand.super_admin_badge') }}
                </span>
            @elseif ($isAdmin)
                <span class="inline-flex items-center rounded-full bg-[#E6F3F7] px-2 py-0.5 text-[11px] font-semibold text-[#083344] dark:bg-[#103A48] dark:text-[#56C2DE]">
                    {{ __('admin.brand.admin_badge') }}
                </span>
            @elseif ($user instanceof \App\Models\User)
                <span class="inline-flex items-center rounded-full bg-[#EDF2F6] px-2 py-0.5 text-[11px] font-semibold text-[#526071] dark:bg-[#1A2633] dark:text-[#93A6B8]">
                    {{ __('admin.brand.support_badge') }}
                </span>
            @endif
        </span>
    </span>
</div>
