@php
    $locale = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $defaultEn = 'LearnVow is undergoing scheduled maintenance. Please check back in a few minutes.';
    $defaultBn = 'LearnVow-এ নির্ধারিত রক্ষণাবেক্ষণ কাজ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';
    $messageEn = $defaultEn;
    $messageBn = $defaultBn;

    try {
        $stored = \App\Models\PlatformSetting::query()
            ->whereIn('key', ['maintenance_message_en', 'maintenance_message_bn'])
            ->pluck('value', 'key')
            ->all();

        if (! empty($stored['maintenance_message_en'])) {
            $messageEn = (string) $stored['maintenance_message_en'];
        }
        if (! empty($stored['maintenance_message_bn'])) {
            $messageBn = (string) $stored['maintenance_message_bn'];
        }
    } catch (\Throwable) {
        // Keep safe defaults if the database is temporarily unavailable during maintenance.
    }

    $headline = $locale === 'bn' ? 'আমরা শীঘ্রই ফিরে আসছি' : "We'll be right back";
    $message = $locale === 'bn' ? $messageBn : $messageEn;
    $brand = $locale === 'bn' ? 'LearnVow · শেখার অঙ্গীকার' : 'LearnVow';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $headline }} — LearnVow</title>
    <style>
        :root { color-scheme: light; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: #F6F8FA;
            color: #111827;
            font-family: Inter, "Noto Sans Bengali", system-ui, -apple-system, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 32rem;
            background: #FFFFFF;
            border: 1px solid #DCE4EC;
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(17, 24, 39, 0.06);
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 0.3rem 0.85rem;
            border-radius: 9999px;
            background: #E6F3F7;
            color: #0B4759;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 1rem;
        }
        h1 {
            margin: 0 0 0.75rem;
            font-size: 1.625rem;
            line-height: 1.3;
            color: #0B4759;
        }
        p {
            margin: 0;
            font-size: 0.95rem;
            line-height: 1.6;
            color: #526071;
        }
        .secondary {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #EDF2F6;
            font-size: 0.85rem;
            color: #526071;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            margin-top: 1.5rem;
            padding: 0 1.25rem;
            border-radius: 0.75rem;
            background: #0F5C73;
            color: #FFFFFF;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .btn:hover { background: #0B4759; }
    </style>
</head>
<body>
    <main class="card" role="status">
        <span class="badge">{{ $brand }} · 503</span>
        <h1>{{ $headline }}</h1>
        <p>{{ $message }}</p>
        <p class="secondary">{{ $locale === 'bn' ? $messageEn : $messageBn }}</p>
        <a href="{{ url('/') }}" class="btn">{{ $locale === 'bn' ? 'আবার চেষ্টা করুন' : 'Try Again' }}</a>
    </main>
</body>
</html>
