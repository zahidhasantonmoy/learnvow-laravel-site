<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>403 — Access Denied | LearnVow</title>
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
            background: #FDF8EE;
            color: #14304A;
            font-family: 'Noto Sans Bengali', ui-sans-serif, system-ui, -apple-system, sans-serif;
            line-height: 1.6;
        }
        header {
            background: #0D3A26;
            color: #FDF8EE;
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .brand {
            font-weight: 700;
            font-size: 1.125rem;
            color: #FDF8EE;
            text-decoration: none;
        }
        nav { display: flex; gap: 1rem; flex-wrap: wrap; }
        nav a {
            color: #FAF5EA;
            text-decoration: none;
            font-size: 0.9375rem;
            padding: 0.25rem 0.5rem;
        }
        nav a:hover { text-decoration: underline; }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
        }
        .card {
            max-width: 32rem;
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #E5DEC9;
            border-radius: 1rem;
            padding: 2.25rem 2rem;
            text-align: center;
            box-shadow: 0 8px 24px rgba(13, 58, 38, 0.06);
        }
        .code {
            display: inline-block;
            font-size: 0.875rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #9A3412;
            background: #FEF3C7;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            margin-bottom: 1rem;
        }
        h1 { font-size: 1.75rem; color: #0D3A26; margin-bottom: 0.75rem; }
        p { color: #334155; font-size: 0.975rem; margin-bottom: 1.75rem; }
        .actions { display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap; }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0.625rem 1.25rem;
            border-radius: 0.625rem;
            background: #1B5E3B;
            color: #FFFFFF;
            font-weight: 600;
            text-decoration: none;
        }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0.625rem 1.25rem;
            border-radius: 0.625rem;
            border: 1px solid #1B5E3B;
            color: #1B5E3B;
            font-weight: 600;
            text-decoration: none;
            background: #FAF5EA;
        }
        footer {
            text-align: center;
            padding: 1rem;
            font-size: 0.8125rem;
            color: #64748B;
        }
    </style>
</head>
<body>
    <header>
        <a href="{{ url('/') }}" class="brand">LearnVow · শেখার অঙ্গীকার</a>
        <nav aria-label="Primary">
            <a href="{{ url('/') }}">Home</a>
            <a href="{{ url('/search') }}">Browse Books</a>
            @auth
                @if(auth()->user()->hasAnyRole(['super-admin', 'admin', 'support']))
                    <a href="{{ url('/admin') }}">Admin Panel</a>
                @endif
            @else
                <a href="{{ url('/login') }}">Log in</a>
            @endauth
        </nav>
    </header>
    <main>
        <div class="card">
            <span class="code">ERROR 403</span>
            <h1>Access Restricted</h1>
            <p>
                You do not have permission to view this page with your current account role.
                এই পেজটি দেখার অনুমতি আপনার অ্যাকাউন্টে নেই।
            </p>
            <div class="actions">
                <a href="{{ url('/') }}" class="btn-primary">Back to Home</a>
                @auth
                    @if(auth()->user()->hasAnyRole(['super-admin', 'admin', 'support']))
                        <a href="{{ url('/admin') }}" class="btn-secondary">Admin Dashboard</a>
                    @elseif(auth()->user()->hasRole('print-partner'))
                        <a href="{{ url('/print-partner') }}" class="btn-secondary">Print Partner Portal</a>
                    @endif
                @else
                    <a href="{{ url('/login') }}" class="btn-secondary">Sign In</a>
                @endauth
            </div>
        </div>
    </main>
    <footer>&copy; {{ date('Y') }} LearnVow</footer>
</body>
</html>
