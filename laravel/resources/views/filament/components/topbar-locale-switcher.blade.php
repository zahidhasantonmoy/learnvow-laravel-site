@php
    $currentLocale = app()->getLocale();
    $redirectUri = request()->getRequestUri();
@endphp
<div class="lv-locale-switch" role="group" aria-label="Language switcher">
    <form method="POST" action="{{ route('locale.switch') }}">
        @csrf
        <input type="hidden" name="locale" value="en">
        <input type="hidden" name="redirect" value="{{ $redirectUri }}">
        <button
            type="submit"
            title="{{ __('admin.locale.switch_to_en') }}"
            class="lv-locale-btn {{ $currentLocale === 'en' ? 'lv-locale-btn--active' : '' }}"
        >
            {{ __('admin.locale.en_short') }}
        </button>
    </form>
    <form method="POST" action="{{ route('locale.switch') }}">
        @csrf
        <input type="hidden" name="locale" value="bn">
        <input type="hidden" name="redirect" value="{{ $redirectUri }}">
        <button
            type="submit"
            title="{{ __('admin.locale.switch_to_bn') }}"
            class="lv-locale-btn {{ $currentLocale === 'bn' ? 'lv-locale-btn--active' : '' }}"
        >
            {{ __('admin.locale.bn_short') }}
        </button>
    </form>
</div>
