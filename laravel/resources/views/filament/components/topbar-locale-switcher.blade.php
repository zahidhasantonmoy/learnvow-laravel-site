@php
    $currentLocale = app()->getLocale();
    $redirectUri = request()->getRequestUri();
@endphp
<div class="inline-flex items-center rounded-full border border-[#DCE4EC] bg-[#EDF2F6] p-0.5 text-xs font-medium dark:border-[#22303D] dark:bg-[#1A2633]" role="group" aria-label="Language switcher">
    <form method="POST" action="{{ route('locale.switch') }}" class="m-0 inline-flex">
        @csrf
        <input type="hidden" name="locale" value="en">
        <input type="hidden" name="redirect" value="{{ $redirectUri }}">
        <button
            type="submit"
            title="{{ __('admin.locale.switch_to_en') }}"
            class="min-h-[32px] rounded-full px-2.5 py-1 transition {{ $currentLocale === 'en' ? 'bg-[#0F5C73] text-white shadow-xs dark:bg-[#56C2DE] dark:text-[#06242E]' : 'text-[#526071] hover:text-[#111827] dark:text-[#93A6B8] dark:hover:text-[#ECF2F8]' }}"
        >
            {{ __('admin.locale.en_short') }}
        </button>
    </form>
    <form method="POST" action="{{ route('locale.switch') }}" class="m-0 inline-flex">
        @csrf
        <input type="hidden" name="locale" value="bn">
        <input type="hidden" name="redirect" value="{{ $redirectUri }}">
        <button
            type="submit"
            title="{{ __('admin.locale.switch_to_bn') }}"
            class="min-h-[32px] rounded-full px-2.5 py-1 transition {{ $currentLocale === 'bn' ? 'bg-[#0F5C73] text-white shadow-xs dark:bg-[#56C2DE] dark:text-[#06242E]' : 'text-[#526071] hover:text-[#111827] dark:text-[#93A6B8] dark:hover:text-[#ECF2F8]' }}"
        >
            {{ __('admin.locale.bn_short') }}
        </button>
    </form>
</div>
