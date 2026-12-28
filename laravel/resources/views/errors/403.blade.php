@php
    $reqPath = ltrim(request()->path(), '/');
    $cookieLocale = request()->cookie('learnvow_locale');
    $sessionLocale = session()->isStarted() ? session('locale') : null;
    $locale = (str_starts_with($reqPath, 'bn/') || $reqPath === 'bn' || $cookieLocale === 'bn' || $sessionLocale === 'bn' || app()->getLocale() === 'bn') ? 'bn' : 'en';
    $homeUrl = url('/' . $locale);
    $browseUrl = url('/' . $locale . '/books');
    $helpUrl = url('/' . $locale . '/help');
    $footerYear = $locale === 'bn' ? \App\Support\BnNumeral::convert((int) date('Y'), true) : date('Y');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0F5C73">
    <title>{{ $locale === 'bn' ? '৪০৩ — প্রবেশাধিকার সংরক্ষিত | লার্নভাউ' : '403 — Access Denied | LearnVow' }}</title>
    <style>
        @font-face {
            font-family: 'Noto Sans Bengali';
            src: url('/fonts/noto-sans-bengali-bengali-400-normal.woff2') format('woff2');
            font-weight: 400;
            font-display: swap;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #F6F8FA;
            color: #111827;
            font-family: 'Inter', 'Noto Sans Bengali', ui-sans-serif, system-ui, -apple-system, sans-serif;
            line-height: 1.65;
        }
        header {
            background: rgba(255, 255, 255, 0.96);
            border-bottom: 1px solid #DCE4EC;
            padding: 0.875rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 1.0625rem;
            color: #0B4759;
            text-decoration: none;
        }
        .tagline {
            font-size: 0.75rem;
            font-weight: 600;
            color: #0F5C73;
            background: #E6F3F7;
            padding: 0.125rem 0.5rem;
            border-radius: 9999px;
        }
        nav { display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center; }
        nav a {
            color: #526071;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.375rem 0.625rem;
            border-radius: 0.5rem;
        }
        nav a:hover { background: #EDF2F6; color: #0B4759; }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .card {
            max-width: 35rem;
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #DCE4EC;
            border-radius: 0.875rem;
            padding: 2.25rem 1.75rem;
            text-align: center;
            box-shadow: 0 8px 24px rgba(15, 92, 115, 0.06);
        }
        .icon-wrap {
            width: 56px;
            height: 56px;
            margin: 0 auto 1rem;
            border-radius: 9999px;
            background: #EEF0FB;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .code {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #5B6AD0;
            background: #EEF0FB;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            margin-bottom: 0.875rem;
        }
        h1 { font-size: 1.625rem; color: #0B4759; margin-bottom: 0.625rem; line-height: 1.3; }
        p { color: #526071; font-size: 0.9375rem; margin-bottom: 1.75rem; }
        .actions { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0.625rem 1.25rem;
            border-radius: 9999px;
            background: #0F5C73;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.9375rem;
            text-decoration: none;
        }
        .btn-primary:hover { background: #0B4759; }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0.625rem 1.25rem;
            border-radius: 9999px;
            border: 1px solid #DCE4EC;
            color: #0B4759;
            font-weight: 600;
            font-size: 0.9375rem;
            text-decoration: none;
            background: #FFFFFF;
        }
        .btn-secondary:hover { background: #EDF2F6; }
        .help-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 0.75rem;
            margin-top: 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #0F5C73;
            text-decoration: none;
        }
        .help-link:hover { text-decoration: underline; }
        footer {
            text-align: center;
            padding: 1rem;
            font-size: 0.8125rem;
            color: #526071;
        }
        @media (max-width: 480px) {
            .tagline { display: none; }
        }
    </style>
</head>
<body>
    <header>
        <a href="{{ $homeUrl }}" class="brand">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2H15l5 5v13.5a1.5 1.5 0 0 1-1.5 1.5h-12A1.5 1.5 0 0 1 5 20.5v-17Z" fill="#E6F3F7" stroke="#0F5C73" stroke-width="1.75" stroke-linejoin="round"/>
                <path d="M15 2v4a1 1 0 0 0 1 1h4" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M9 12.5l2.2 2.2L15.5 10" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>LearnVow</span>
            <span class="tagline">শেখার অঙ্গীকার</span>
        </a>
        <nav aria-label="Primary">
            <a href="{{ $homeUrl }}">{{ $locale === 'bn' ? 'হোম' : 'Home' }}</a>
            <a href="{{ $browseUrl }}">{{ $locale === 'bn' ? 'বই দেখুন' : 'Browse Books' }}</a>
            @auth
                @if(auth()->user()->hasAnyRole(['super-admin', 'admin', 'support']))
                    <a href="{{ url('/admin') }}">{{ $locale === 'bn' ? 'অ্যাডমিন প্যানেল' : 'Admin Panel' }}</a>
                @endif
            @else
                <a href="{{ url('/' . $locale . '/login') }}">{{ $locale === 'bn' ? 'লগইন' : 'Log in' }}</a>
            @endauth
        </nav>
    </header>
    <main>
        <div class="card">
            <div class="icon-wrap" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <rect x="4" y="11" width="16" height="10" rx="2" stroke="#5B6AD0" stroke-width="1.75"/>
                    <path d="M8 11V7a4 4 0 1 1 8 0v4" stroke="#5B6AD0" stroke-width="1.75" stroke-linecap="round"/>
                </svg>
            </div>
            <span class="code">{{ $locale === 'bn' ? 'ত্রুটি ৪০৩' : 'ERROR 403' }}</span>
            <h1>{{ $locale === 'bn' ? 'এই পেজে আপনার প্রবেশাধিকার নেই' : 'You do not have access to this page' }}</h1>
            <p>
                {{ $locale === 'bn'
                    ? 'আপনার বর্তমান অ্যাকাউন্টে এই পেজটি দেখার অনুমতি নেই। সঠিক অ্যাকাউন্ট দিয়ে লগইন করুন অথবা হোমে ফিরে যান।'
                    : 'You do not have permission to view this page with your current account. Sign in with an authorized account or return home.' }}
            </p>
            <div class="actions">
                @auth
                    <a href="{{ $homeUrl }}" class="btn-primary">{{ $locale === 'bn' ? 'হোমে ফিরুন' : 'Go to Home' }}</a>
                    @if(auth()->user()->hasAnyRole(['super-admin', 'admin', 'support']))
                        <a href="{{ url('/admin') }}" class="btn-secondary">{{ $locale === 'bn' ? 'অ্যাডমিন ড্যাশবোর্ড' : 'Admin Dashboard' }}</a>
                    @elseif(auth()->user()->hasRole('print-partner'))
                        <a href="{{ url('/print-partner') }}" class="btn-secondary">{{ $locale === 'bn' ? 'প্রিন্ট পার্টনার পোর্টাল' : 'Print Partner Portal' }}</a>
                    @endif
                @else
                    <a href="{{ url('/' . $locale . '/login') }}" class="btn-primary">{{ $locale === 'bn' ? 'লগইন করুন' : 'Log in' }}</a>
                    <a href="{{ $homeUrl }}" class="btn-secondary">{{ $locale === 'bn' ? 'হোমে ফিরুন' : 'Go to Home' }}</a>
                @endauth
            </div>
            <a href="{{ $helpUrl }}" class="help-link">{{ $locale === 'bn' ? 'হেল্প সেন্টারে যান →' : 'Visit Help Center →' }}</a>
        </div>
    </main>
    <footer>&copy; {{ $footerYear }} LearnVow · শেখার অঙ্গীকার</footer>
</body>
</html>
