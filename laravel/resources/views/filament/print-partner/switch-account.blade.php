@php
    $locale = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $backUrl = $user->hasAnyRole(['super-admin', 'admin', 'support'])
        ? url('/admin')
        : ($user->isApprovedAuthor() ? route('author.dashboard') : url('/'));
    $backLabel = $user->hasAnyRole(['super-admin', 'admin', 'support'])
        ? ($locale === 'bn' ? 'অ্যাডমিন প্যানেলে ফিরে যান' : 'Back to Admin Panel')
        : ($user->isApprovedAuthor()
            ? ($locale === 'bn' ? 'অথর স্টুডিওতে ফিরে যান' : 'Back to Author Studio')
            : ($locale === 'bn' ? 'লার্নভাউ-তে ফিরে যান' : 'Return to LearnVow'));
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $locale === 'bn' ? 'অ্যাকাউন্ট পরিবর্তন করুন' : 'Switch Account' }} — LearnVow Print Partner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F6F8FA] text-[#111827] min-h-screen flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-md rounded-2xl bg-white border border-[#DCE4EC] p-7 shadow-sm space-y-5">
        <div class="space-y-2">
            <span class="inline-flex items-center rounded-full bg-[#E6F3F7] text-[#0B4759] px-3 py-1 text-xs font-bold">
                LearnVow Print Partner
            </span>
            <h1 class="font-serif text-2xl font-bold text-[#0B4759]">
                {{ $locale === 'bn' ? 'অন্য অ্যাকাউন্টে লগইন করা আছে' : 'Signed in as a different role' }}
            </h1>
            <p class="text-sm text-[#526071] leading-relaxed">
                @if ($locale === 'bn')
                    আপনি বর্তমানে <strong>{{ $user->email }}</strong> ({{ $roleLabel }}) হিসেবে লগইন আছেন। আপনার বর্তমান সেশন নিরাপদ রাখা হয়েছে। Print Partner পোর্টালে ঢুকতে চাইলে নিচের বাটনে ক্লিক করে অ্যাকাউন্ট পরিবর্তন করুন।
                @else
                    You are currently signed in as <strong>{{ $user->email }}</strong> ({{ $roleLabel }}). Your current session has been kept safe. Use the button below only if you want to sign out and switch to a Print Partner account.
                @endif
            </p>
        </div>

        <div class="space-y-3 pt-1">
            <form method="POST" action="{{ route('print_partner.switch_account') }}">
                @csrf
                <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-[#0F5C73] hover:bg-[#0B4759] text-white text-sm font-semibold transition cursor-pointer">
                    {{ $locale === 'bn' ? 'সাইন আউট করে Print Partner লগইনে যান' : 'Sign Out & Go to Print Partner Login' }}
                </button>
            </form>

            <a href="{{ $backUrl }}" class="w-full min-h-12 px-5 inline-flex items-center justify-center rounded-xl border border-[#DCE4EC] bg-[#F6F8FA] hover:bg-[#EDF2F6] text-sm font-semibold text-[#111827] transition">
                {{ $backLabel }}
            </a>
        </div>
    </main>
</body>
</html>
