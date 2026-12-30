<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class LegalAndSeoController extends Controller
{
    public const LEGAL_SLUGS = ['privacy', 'terms', 'refund', 'copyright', 'data-deletion'];

    public function legal(?string $locale = null, ?string $slug = null): View
    {
        $resolved = $slug ?? $locale ?? '';
        abort_unless(in_array($resolved, self::LEGAL_SLUGS, true), 404);

        return view('legal.show', [
            'slug' => $resolved,
            'document' => $this->resolveLegalDocument($resolved, app()->getLocale()),
        ]);
    }

    public function cmsPage(?string $locale = null, ?string $slug = null): View
    {
        $resolved = $slug ?? $locale ?? '';
        $page = Page::query()
            ->where('slug', $resolved)
            ->where('is_published', true)
            ->where(function ($query): void {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->firstOrFail();

        return view('legal.page', [
            'page' => $page,
        ]);
    }

    public function about(): View
    {
        $isBn = app()->getLocale() === 'bn';

        return view('legal.show', [
            'slug' => 'about',
            'document' => [
                'title' => $isBn ? 'LearnVow সম্পর্কে (শেখার অঙ্গীকার)' : 'About LearnVow (শেখার অঙ্গীকার)',
                'meta' => $isBn
                    ? 'LearnVow বাংলাদেশের নিজস্ব বাংলা ও ইংরেজি ইবুক, অডিওবুক ও স্থানীয় প্রিন্ট-অন-ডিমান্ড প্ল্যাটফর্ম।'
                    : 'LearnVow is a Bangladesh-first Bengali and English ebook, audiobook, and local print-on-demand platform.',
                'updated' => '2026-12-28',
                'sections' => $isBn ? [
                    [
                        'heading' => 'আমাদের লক্ষ্য',
                        'body' => 'বাংলা ও ইংরেজি বই পড়াকে সবার জন্য সহজ, দ্রুত এবং আরামদায়ক করা — এমনকি সাধারণ অ্যান্ড্রয়েড ফোন ও ধীরগতির ইন্টারনেটেও। স্পষ্ট বাংলা টাইপোগ্রাফি (Noto Serif Bengali ও Hind Siliguri), অফলাইন রিডার সিঙ্ক এবং বিকাশ/নগদ পেমেন্টের মাধ্যমে আমরা বাংলাদেশের পাঠকদের জন্য একটি বিশ্বস্ত পড়ার ঠিকানা গড়ে তুলছি।',
                    ],
                    [
                        'heading' => 'লেখকদের জন্য ন্যায্য ৮০% রয়্যালটি',
                        'body' => 'প্রতিটি একক বই বিক্রির নেট আয়ের ৮০% সরাসরি লেখকের অ্যাকাউন্টে যায়। এছাড়া LearnVow Premium সাবস্ক্রিপশন পুলের নেট আয়ের ৮০% পাঠকদের পড়ার সময়ের অনুপাতে লেখকদের মধ্যে মাসিকভাবে বণ্টন করা হয়।',
                    ],
                    [
                        'heading' => 'ফ্রি ও পাবলিক-ডোমেইন সাহিত্য',
                        'body' => 'আমাদের সব ফ্রি ও পাবলিক-ডোমেইন ক্লাসিক বই সম্পূর্ণ DRM-মুক্ত। যেকোনো পাঠক বিনামূল্যে পড়তে এবং ডাউনলোড করতে পারেন।',
                    ],
                    [
                        'heading' => 'যোগাযোগ ও সহায়তা',
                        'body' => 'যেকোনো প্রশ্ন, পরামর্শ বা কপিরাইট অভিযোগের জন্য আমাদের যোগাযোগ পেজ ব্যবহার করুন অথবা support@vynixcore.top-এ ইমেইল করুন।',
                    ],
                ] : [
                    [
                        'heading' => 'Our Mission',
                        'body' => 'LearnVow makes reading Bengali and English books effortless, fast, and accessible — even on affordable Android phones and slower connections. With crisp self-hosted Bengali fonts (Noto Serif Bengali and Hind Siliguri), synced progress, and bKash/Nagad payments, we are building a calm, reliable reading home for Bangladesh.',
                    ],
                    [
                        'heading' => 'Fair 80% Author Royalties',
                        'body' => 'Approved authors keep 80% of net revenue on every direct book sale, plus a reading-time share from the 80% LearnVow Premium author pool with transparent monthly bKash payouts.',
                    ],
                    [
                        'heading' => 'DRM-Free Classics & Responsible Copyright',
                        'body' => 'Free and public-domain books on LearnVow are DRM-free by design. We enforce a strict 48-hour takedown SLA for copyright and abuse reports.',
                    ],
                    [
                        'heading' => 'Get in Touch',
                        'body' => 'Questions, feedback, or partnership inquiries? Reach out via our Contact page or email support@vynixcore.top.',
                    ],
                ],
            ],
        ]);
    }

    public function contact(): View
    {
        return view('legal.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        // Anti-spam honeypot: silently accept bot submissions without sending mail.
        if (filled($request->input('website'))) {
            $msg = app()->getLocale() === 'bn'
                ? 'ধন্যবাদ! আপনার বার্তাটি আমাদের কাছে পৌঁছেছে।'
                : 'Thank you! Your message has been received.';

            return back()->with('status', $msg);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $user = $request->user();

            $ticket = SupportTicket::query()->create([
                'user_id' => $user?->id,
                'requester_name' => $validated['name'],
                'requester_email' => $validated['email'],
                'subject' => '[Contact] '.$validated['subject'],
                'status' => 'open',
                'last_replied_by' => $user?->id,
                'last_replied_at' => now(),
            ]);

            SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $user?->id,
                'sender_role' => $user ? 'reader' : 'guest',
                'body' => $validated['message'],
                'is_internal' => false,
            ]);
        });

        Log::info('Public contact form submitted', [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'ip' => $request->ip(),
            'length' => strlen($validated['message']),
        ]);

        $recipient = (string) (config('mail.from.address') ?: 'support@vynixcore.top');
        if ($recipient !== '' && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            try {
                $body = "Name: {$validated['name']}\nEmail: {$validated['email']}\nSubject: {$validated['subject']}\n\n{$validated['message']}";
                Mail::raw($body, function ($mail) use ($recipient, $validated): void {
                    $mail->to($recipient)
                        ->replyTo($validated['email'], $validated['name'])
                        ->subject('[LearnVow Contact] '.$validated['subject']);
                });
            } catch (Throwable $e) {
                Log::warning('Contact form mail delivery skipped/failed', ['error' => $e->getMessage()]);
            }
        }

        $msg = app()->getLocale() === 'bn'
            ? 'ধন্যবাদ! আপনার বার্তাটি সফলভাবে জমা হয়েছে। আমাদের টিম শীঘ্রই উত্তর দেবে।'
            : 'Thank you! Your message has been submitted. Our team will get back to you soon.';

        return back()->with('status', $msg);
    }

    public function faq(): View
    {
        $isBn = app()->getLocale() === 'bn';

        $dbFaqs = Schema::hasTable('faqs')
            ? Faq::query()->published()->get()
            : collect();

        if ($dbFaqs->isNotEmpty()) {
            $faqs = $dbFaqs->map(fn (Faq $row): array => [
                'q' => $isBn ? $row->question_bn : $row->question_en,
                'a' => $isBn ? $row->answer_bn : $row->answer_en,
            ])->all();

            return view('legal.faq', [
                'faqs' => $faqs,
            ]);
        }

        $faqs = $isBn ? [
            [
                'q' => 'LearnVow-তে বই বা LearnVow Premium কীভাবে কিনব?',
                'a' => 'লঞ্চের সময় আপনি বিকাশ বা নগদ সেন্ড মানি করে TrxID জমা দিতে পারেন। আমাদের অ্যাডমিন যাচাই করলেই বই বা সাবস্ক্রিপশন আপনার অ্যাকাউন্টে চালু হয়ে যাবে। এছাড়া অ্যাকাউন্ট ব্যালেন্স দিয়ে এক ক্লিকে কেনা যায়।',
            ],
            [
                'q' => 'LearnVow Premium-এর দাম কত এবং ফ্রি ট্রায়াল কীভাবে কাজ করে?',
                'a' => 'LearnVow Premium-এর মাসিক মূল্য ৳৯৯ এবং প্রতি অ্যাকাউন্টে একবার ৭ দিনের ফ্রি ট্রায়াল পাওয়া যায়। বাতিল করলেও মেয়াদ শেষ হওয়া পর্যন্ত সব প্রিমিয়াম বই পড়া যায়।',
            ],
            [
                'q' => '৭ দিনের রিফান্ড নীতি কীভাবে কাজ করে?',
                'a' => 'ভুল পেমেন্ট, ডুপ্লিকেট TrxID বা প্রযুক্তিগত সমস্যার ক্ষেত্রে ৭ দিনের মধ্যে রিফান্ড আবেদন করা যায়। রিফান্ড মূল পেমেন্ট মাধ্যমে (বিকাশ/নগদ) অথবা অ্যাকাউন্ট ব্যালেন্সে ফেরত দেওয়া হয়; ব্যালেন্স ক্যাশ-আউট করা যায় না।',
            ],
            [
                'q' => 'লেখকরা কত শতাংশ রয়্যালটি পান?',
                'a' => 'প্রতিটি বই বিক্রির নেট আয়ের (পেমেন্ট ফি বাদে) ৮০% লেখক পান। এছাড়া LearnVow Premium সাবস্ক্রিপশন পুলের নেট আয়ের ৮০% পাঠকদের পড়ার সময় অনুযায়ী লেখকদের মধ্যে ভাগ হয়।',
            ],
            [
                'q' => 'ফ্রি ও পাবলিক-ডোমেইন বইগুলো কি DRM-মুক্ত?',
                'a' => 'হ্যাঁ। সব ফ্রি ও পাবলিক-ডোমেইন বই সম্পূর্ণ DRM-মুক্ত এবং সরাসরি EPUB হিসেবে ডাউনলোড করা যায়।',
            ],
            [
                'q' => 'বইয়ের প্রিন্ট কপি বা প্রিন্ট-রেডি PDF কি পাওয়া যায়?',
                'a' => 'যে বইগুলোতে লেখক প্রিন্ট অপশন চালু করেছেন, সেগুলো বাংলাদেশের স্থানীয় প্রেস-পার্টনারের মাধ্যমে ক্যাশ অন ডেলিভারি (COD) বা বিকাশ/নগদে অর্ডার করা যায়, অথবা ব্যক্তিগত ব্যবহারের জন্য ওয়াটারমার্কযুক্ত প্রিন্ট-রেডি PDF কেনা যায়।',
            ],
        ] : [
            [
                'q' => 'How do I buy a book or LearnVow Premium at launch?',
                'a' => 'Send money via bKash or Nagad and submit your TrxID at checkout. Once verified by our Admin team, your book or subscription activates immediately. You can also top up your Account Balance for one-tap purchases.',
            ],
            [
                'q' => 'How much is LearnVow Premium and how does the 7-day trial work?',
                'a' => 'LearnVow Premium is ৳99/month with a one-time 7-day free trial per account. If you cancel, you retain full access until your current billing period ends, and books you purchased individually stay in your library forever.',
            ],
            [
                'q' => 'What is LearnVow’s 7-day refund policy?',
                'a' => 'Eligible refund requests submitted within 7 days (duplicate transfer, technical defect, or unfulfilled order) are refunded to the original bKash/Nagad method or Account Balance. Account Balance is a non-cash-out store ledger.',
            ],
            [
                'q' => 'What royalty share do authors earn on LearnVow?',
                'a' => 'Approved authors earn 80% of net revenue (after payment fees) per book sale, plus a reading-time share from the 80% LearnVow Premium author pool (qualifying at >= 10 minutes or >= 10% read).',
            ],
            [
                'q' => 'Are free and public-domain books DRM-free?',
                'a' => 'Yes. All free and public-domain books on LearnVow are DRM-free by design and downloadable without watermarks.',
            ],
            [
                'q' => 'Can I order a printed book or licensed print-ready PDF?',
                'a' => 'For opt-in books, you can order a locally printed paperback delivered across Bangladesh (COD or bKash/Nagad) with transparent pricing, or buy a higher-tier licensed print-ready PDF watermarked with your name and order number for personal use.',
            ],
        ];

        return view('legal.faq', [
            'faqs' => $faqs,
        ]);
    }

    public function royaltyPolicy(): View
    {
        $isBn = app()->getLocale() === 'bn';

        return view('legal.show', [
            'slug' => 'royalty-policy',
            'document' => [
                'title' => $isBn ? '৮০% লেখক রয়্যালটি নীতিমালা' : '80% Author Royalty Policy',
                'meta' => $isBn
                    ? 'LearnVow-তে প্রতিটি বই বিক্রির ৮০% নেট রয়্যালটি, সাবস্ক্রিপশন পুল ও মাসিক বিকাশ পেআউট নীতিমালা।'
                    : 'LearnVow 80% net author royalty policy, LearnVow Premium reading-time pool, and monthly bKash payouts.',
                'updated' => '2026-11-17',
                'sections' => $isBn ? [
                    [
                        'heading' => 'প্রতিটি বই বিক্রিতে ৮০% নেট আয়',
                        'body' => 'প্রতিটি একক বই বিক্রির পর পেমেন্ট প্রসেসিং ফি বাদ দিয়ে নিট আয়ের ৮০% সরাসরি লেখকের অ্যাকাউন্টে জমা হয়। প্রতিটি অর্ডারের রশিদ ও আয়ের খাতা Author Studio-তে স্বচ্ছভাবে দেখা যায়।',
                    ],
                    [
                        'heading' => 'LearnVow Premium সাবস্ক্রিপশন লেখক পুল (অনুমোদিত ২০২৬-১১-১৭)',
                        'body' => 'মাসিক LearnVow Premium (৳৯৯/মাস) নেট আয়ের ৮০% অংশগ্রহণকারী লেখকদের মধ্যে যোগ্য পড়ার সময়ের অনুপাতে ভাগ হয়। অন্তত ১০ মিনিট বা বইয়ের ১০% পড়লে তা যোগ্য বলে গণ্য হয়।',
                    ],
                    [
                        'heading' => 'মাসিক বিকাশ পেআউট',
                        'body' => 'উত্তোলনযোগ্য ব্যালেন্স কমপক্ষে ৳৫০০ হলে লেখক প্রতি মাসে নিজের বিকাশ নম্বরে পেআউট অনুরোধ করতে পারেন। সুপার অ্যাডমিন অনুমোদন করে TrxID রেফারেন্সসহ পরিশোধ করেন।',
                    ],
                ] : [
                    [
                        'heading' => '80% of Net Revenue Per Book Sale',
                        'body' => 'Authors earn 80% of net revenue (sale price minus payment fees) on every direct book purchase. Every order stores gross, fee, share percentage, and net author share transparently.',
                    ],
                    [
                        'heading' => 'LearnVow Premium Author Pool (Approved 2026-11-17)',
                        'body' => '80% of monthly LearnVow Premium net subscription revenue is distributed to participating authors proportionally by qualifying reading time (at least 10 minutes or 10% of the book).',
                    ],
                    [
                        'heading' => 'Monthly bKash Payout Cycle',
                        'body' => 'Once your available royalty balance reaches ৳500, you can request a payout to your verified bKash number. Super Admin reviews and disburses monthly with downloadable PDF statements.',
                    ],
                ],
            ],
        ]);
    }

    public function publishingGuide(): View
    {
        $isBn = app()->getLocale() === 'bn';

        return view('legal.show', [
            'slug' => 'publishing-guide',
            'document' => [
                'title' => $isBn ? 'LearnVow-তে বই প্রকাশের গাইড' : 'Author Publishing Guide',
                'meta' => $isBn
                    ? 'LearnVow-তে লেখক আবেদন, মেটাডেটা, সরাসরি Cloudflare R2 আপলোড এবং বই প্রকাশের ধাপসমূহ।'
                    : 'Step-by-step guide to applying as an author, uploading EPUB/audiobooks directly to R2, and publishing on LearnVow.',
                'updated' => '2026-12-01',
                'sections' => $isBn ? [
                    [
                        'heading' => 'ধাপ ১: লেখক অ্যাকাউন্ট অনুমোদন',
                        'body' => 'আপনার সাধারণ পাঠক অ্যাকাউন্ট থেকেই /become-author পেজে গিয়ে কলম-নাম, বায়ো, বিকাশ নম্বর ও NID ডকুমেন্ট জমা দিন। অ্যাডমিন যাচাই করলেই Author Studio চালু হবে।',
                    ],
                    [
                        'heading' => 'ধাপ ২: মেটাডেটা ও সরাসরি R2 আপলোড',
                        'body' => 'Author Studio থেকে বইয়ের বাংলা ও ইংরেজি শিরোনাম, মূল্য, নমুনা অংশ ও প্রিন্ট অপশন সেভ করুন। পরের ধাপে EPUB, PDF, কভার ও অডিওবুক অধ্যায় সরাসরি Cloudflare R2-তে আপলোড করুন।',
                    ],
                    [
                        'heading' => 'ধাপ ৩: রিভিউ ও প্রকাশ',
                        'body' => 'রিভিউতে পাঠালে অ্যাডমিন ফাইল ও মেটাডেটা যাচাই করে প্রকাশ করেন। প্রকাশিত বইয়ের প্রথম অধ্যায়ের নমুনা সার্চ ইঞ্জিনে উন্মুক্ত থাকে এবং পুরো বই সুরক্ষিত রিডারে স্ট্রিম হয়।',
                    ],
                ] : [
                    [
                        'heading' => 'Step 1: Apply from Your Reader Account',
                        'body' => 'Authors do not need a separate account. Apply at /become-author with your pen name, bio, bKash payout number, and government ID. Once approved by Admin, Author Studio unlocks on the same login.',
                    ],
                    [
                        'heading' => 'Step 2: Metadata, Pricing & Direct-to-R2 Uploads',
                        'body' => 'Create your book draft in Author Studio with Bengali & English titles, pricing, sample percentage, and optional print opt-ins, then upload your EPUB, PDF, cover, or audiobook MP3 chapters directly to Cloudflare R2.',
                    ],
                    [
                        'heading' => 'Step 3: Review, Publish & Earn',
                        'body' => 'Submit your draft for Admin review. Once published, readers can sample chapter 1 publicly and buy or stream the full book securely while you track 80% net royalties in real time.',
                    ],
                ],
            ],
        ]);
    }

    public function blogIndex(): View
    {
        return view('blog.index', [
            'articles' => $this->blogArticles(app()->getLocale()),
        ]);
    }

    public function blogShow(?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $articles = $this->blogArticles(app()->getLocale());
        $article = collect($articles)->firstWhere('slug', $resolvedSlug);
        abort_if($article === null, 404);

        return view('blog.show', [
            'article' => $article,
        ]);
    }

    /**
     * @return list<array{slug: string, category: string, published_at: string, title: string, excerpt: string, paragraphs: list<string>}>
     */
    private function blogArticles(string $locale): array
    {
        if ($locale === 'bn') {
            return [
                [
                    'slug' => 'how-learnvow-80-percent-royalty-works',
                    'category' => 'লেখকদের জন্য',
                    'published_at' => '2026-12-01',
                    'title' => 'LearnVow-তে লেখকরা কীভাবে ৮০% নেট রয়্যালটি ও সাবস্ক্রিপশন পুল থেকে আয় করেন',
                    'excerpt' => 'বইপ্রতি বিক্রি, LearnVow Premium পড়ার সময়ভিত্তিক পুল এবং মাসিক বিকাশ পেআউটের স্বচ্ছ হিসাব।',
                    'paragraphs' => [
                        'বাংলাদেশের লেখকদের জন্য ন্যায্য ও স্বচ্ছ রয়্যালটি নিশ্চিত করতে LearnVow প্রতিটি একক বই বিক্রিতে পেমেন্ট ফি বাদে নিট আয়ের ৮০% সরাসরি লেখককে দেয়।',
                        'এছাড়া LearnVow Premium (৳৯৯/মাস) সাবস্ক্রিপশনের নেট আয়ের ৮০% একটি মাসিক লেখক পুলে জমা হয় এবং পাঠকদের যোগ্য পড়ার সময় (কমপক্ষে ১০ মিনিট বা বইয়ের ১০%) অনুযায়ী লেখকদের মধ্যে ভাগ করা হয়।',
                        'ব্যালেন্স ৳৫০০ হলেই Author Studio থেকে বিকাশ পেআউট অনুরোধ করা যায় এবং প্রতিটি পেআউটের PDF স্টেটমেন্ট ডাউনলোড করা যায়।',
                    ],
                ],
                [
                    'slug' => 'bengali-ebook-reader-offline-guide',
                    'category' => 'পাঠকদের জন্য',
                    'published_at' => '2026-12-01',
                    'title' => 'স্পষ্ট বাংলা ফন্টে ইবুক পড়া ও অফলাইন লাইব্রেরি ব্যবহারের গাইড',
                    'excerpt' => 'কম ডেটায় দ্রুত লোডিং, Noto Serif Bengali রিডিং ফন্ট, বুকমার্ক, হাইলাইট ও বাংলা অভিধান।',
                    'paragraphs' => [
                        'LearnVow-এর রিডার বাংলাদেশের মোবাইল নেটওয়ার্ক ও কম ডেটা ব্যবহারের কথা মাথায় রেখে তৈরি। আমাদের বাংলা রিডিং ফন্ট (Noto Serif Bengali) সেলফ-হোস্টেড, তাই যেকোনো ফোনে স্পষ্ট দেখা যায়।',
                        'বই পড়ার সময় যেকোনো শব্দে চাপ দিয়ে বাংলা ও ইংরেজি অর্থ দেখা যায়, ৪ রঙে হাইলাইট ও নোট রাখা যায় এবং সব ডিভাইসে পড়ার অগ্রগতি অটোমেটিক সিঙ্ক হয়।',
                        'সব ফ্রি ও পাবলিক-ডোমেইন বই সম্পূর্ণ DRM-মুক্ত এবং অফলাইনে পড়ার জন্য ক্যাশ করে রাখা যায়।',
                    ],
                ],
            ];
        }

        return [
            [
                'slug' => 'how-learnvow-80-percent-royalty-works',
                'category' => 'For Authors',
                'published_at' => '2026-12-01',
                'title' => 'How LearnVow Pays Bangladeshi Authors 80% Net Revenue & Subscription Pool Shares',
                'excerpt' => 'A transparent breakdown of per-book royalties, the reading-time Premium pool, and monthly bKash payouts.',
                'paragraphs' => [
                    'LearnVow is built so Bangladeshi authors keep 80% of net revenue (price minus payment fees) on every direct book purchase, with every ledger row visible in Author Studio.',
                    'Under the LearnVow Premium Author Pool rule (approved 2026-11-17), 80% of monthly net subscription revenue is shared proportionally by qualifying reading time (at least 10 minutes or 10% of a book).',
                    'Once an author’s available balance reaches ৳500, they can request a monthly bKash payout and download PDF statements for their records.',
                ],
            ],
            [
                'slug' => 'bengali-ebook-reader-offline-guide',
                'category' => 'For Readers',
                'published_at' => '2026-12-01',
                'title' => 'Reading Bengali Ebooks Smoothly on Mobile: Fonts, Highlights & Offline Mode',
                'excerpt' => 'How LearnVow delivers crisp self-hosted Bengali typography, word-tap dictionary lookups, and PWA offline reading.',
                'paragraphs' => [
                    'LearnVow bundles self-hosted Noto Serif Bengali and Hind Siliguri fonts so Bengali typography stays sharp even on low-bandwidth mobile connections.',
                    'Readers can customize paper, sepia, night, and white themes, adjust line-height and font sizes, highlight in four colors, and sync progress seamlessly across up to 3 devices.',
                    'All free and public-domain classics on LearnVow are DRM-free by design and available without watermarks.',
                ],
            ],
        ];
    }

    public function llmsTxt(): Response
    {
        $settings = app(\App\Services\AdminOperationsService::class)->currentSettings();
        abort_unless((bool) ($settings['ai_llms_txt_enabled'] ?? 1), 404);
        $authorOptOutEnabled = (bool) ($settings['ai_author_optout_enabled'] ?? 0);

        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->get(['name', 'name_en', 'slug']);
        $featuredBooks = Book::query()->published()->orderByDesc('reads_count')->limit(15)->get(['title', 'title_en', 'slug']);

        $lines = [
            '# LearnVow (শেখার অঙ্গীকার)',
            '',
            '> Bangladesh-first Bengali & English ebook, audiobook, and local print-on-demand platform.',
            '',
            '## Public Indexable Sections',
            '- Home (EN): '.url('/en'),
            '- Home (BN): '.url('/bn'),
            '- Browse Catalogue: '.url('/en/books'),
            '- Free & Public-Domain Books: '.url('/en/books?filter=free'),
            '- Help & FAQ: '.url('/en/help'),
            '- Reading Circles: '.url('/en/clubs'),
            '- XML Sitemap: '.url('/sitemap.xml'),
            '',
            '## Legal & Trust Policies',
            '- Privacy Policy: '.url('/en/legal/privacy'),
            '- Terms of Service: '.url('/en/legal/terms'),
            '- 7-Day Refund Policy: '.url('/en/legal/refund'),
            '- Copyright & 48-Hour Takedown: '.url('/en/legal/copyright'),
            '',
            '## Categories',
        ];

        foreach ($categories as $cat) {
            $lines[] = "- {$cat->name_en} ({$cat->name}): ".url('/en/categories/'.$cat->slug);
        }

        $lines[] = '';
        $lines[] = '## Featured Books (Public Sample Excerpts Available)';
        foreach ($featuredBooks as $book) {
            $label = $book->title_en ? "{$book->title} ({$book->title_en})" : $book->title;
            $lines[] = "- {$label}: ".url('/bn/books/'.$book->slug);
        }

        $lines[] = '';
        $lines[] = '## Crawler Policy';
        $lines[] = '- Answer crawlers (OAI-SearchBot, PerplexityBot, ClaudeBot, Google-Extended): ALLOWED on public catalog, sample excerpts, author pages, categories, series, clubs, and FAQ.';
        if ($authorOptOutEnabled) {
            $lines[] = '- Author AI Opt-Out Controls: ENABLED (authors may request exclusion from AI answer citations).';
        }
        $lines[] = '- Training-only crawlers (GPTBot, CCBot, Bytespider): DISALLOWED.';
        $lines[] = '- Private routes (/reader/, /audiobook/, /checkout/, /wallet/, /account/, /admin/, /print-partner/, /api/): DISALLOWED & noindex.';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @return array{title: string, meta: string, updated: string, sections: list<array{heading: string, body: string}>}
     */
    private function resolveLegalDocument(string $slug, string $locale): array
    {
        $isBn = $locale === 'bn';

        return match ($slug) {
            'privacy' => [
                'title' => __('launch.legal.privacy_title'),
                'meta' => $isBn ? 'LearnVow কীভাবে আপনার ফোন নম্বর, পড়ার তথ্য ও পেমেন্ট রেকর্ড সুরক্ষিত রাখে।' : 'How LearnVow collects, encrypts, and protects reader and author data in Bangladesh.',
                'updated' => '2026-11-30',
                'sections' => [
                    [
                        'heading' => $isBn ? 'আমরা কোন তথ্য সংগ্রহ করি' : 'Information We Collect',
                        'body' => $isBn
                            ? 'অ্যাকাউন্টের জন্য ফোন নম্বর (OTP লগইন), ঐচ্ছিক ইমেইল, পড়ার অগ্রগতি, বুকমার্ক, হাইলাইট এবং ম্যানুয়াল পেমেন্টের TrxID সংরক্ষণ করা হয়। লেখকদের NID, ব্যাংক ও বিকাশ তথ্য ডাটাবেজে এনক্রিপ্ট করে রাখা হয়।'
                            : 'We store your verified phone number (passwordless OTP login), optional email, reading progress, bookmarks, highlights, and manual payment TrxID records. Author NID, bank, and bKash payout details are encrypted at rest.',
                    ],
                    [
                        'heading' => $isBn ? 'নিরাপত্তা ও গোপনীয়তা' : 'Security & Data Rights',
                        'body' => $isBn
                            ? 'আমরা কখনোই আপনার বিকাশ বা নগদ পিন সংগ্রহ করি না। আপনার অ্যাকাউন্ট ও ডেটা মুছে ফেলতে বা সংশোধন করতে আমাদের সাপোর্টে যোগাযোগ করতে পারেন।'
                            : 'LearnVow never collects or stores MFS PINs or gateway passwords. Paid files are stored in private Cloudflare R2 storage and streamed via 15-minute signed URLs. Contact support to request account export or deletion.',
                    ],
                ],
            ],
            'terms' => [
                'title' => __('launch.legal.terms_title'),
                'meta' => $isBn ? 'LearnVow প্ল্যাটফর্ম, সাবস্ক্রিপশন, প্রিন্ট এবং লেখক প্রকাশনার শর্তাবলি।' : 'Terms governing LearnVow reader accounts, Premium subscriptions, print orders, and author publishing.',
                'updated' => '2026-11-30',
                'sections' => [
                    [
                        'heading' => $isBn ? 'ব্যক্তিগত ব্যবহারের লাইসেন্স ও ডিভাইস সীমা' : 'Personal License & 3-Device Limit',
                        'body' => $isBn
                            ? 'ক্রয়কৃত ইবুক, অডিওবুক ও ওয়াটারমার্ককৃত প্রিন্ট-রেডি PDF কেবল ব্যক্তিগত ব্যবহারের জন্য। প্রতিটি অ্যাকাউন্ট সর্বোচ্চ ৩টি সক্রিয় ডিভাইসে ব্যবহার করা যাবে। পুনর্বিতরণ বা পাইরেসি নিষিদ্ধ।'
                            : 'Purchased ebooks, audiobooks, and watermarked print-ready PDFs are licensed strictly for personal, non-commercial use on up to 3 active devices per account. Redistribution or piracy results in account termination.',
                    ],
                    [
                        'heading' => $isBn ? 'লেখক প্রকাশনা চুক্তি (v1.0-2026)' : 'Author Publishing Contract (v1.0-2026)',
                        'body' => $isBn
                            ? 'বই প্রকাশের মাধ্যমে লেখক নিশ্চিত করেন যে বইটির বৈধ স্বত্ব (অথবা লিখিত কমিশন চুক্তি) তাঁর রয়েছে। নেট আয়ের ৮০% লেখক এবং ২০% LearnVow পাবে; ন্যূনতম পেআউট ৳৫০০ (মাসিক চক্র)।'
                            : 'By submitting a manuscript for publication, the author confirms valid copyright or written commission assignment, accepts the 80% net author royalty / 20% platform split (monthly payouts, ৳500 minimum), and agrees to our 48-hour takedown policy.',
                    ],
                ],
            ],
            'refund' => [
                'title' => __('launch.legal.refund_title'),
                'meta' => $isBn ? 'LearnVow-এর ৭ দিনের রিফান্ড নীতি, ডুপ্লিকেট TrxID ও প্রিন্ট অর্ডার পুনঃছাপার নিয়ম।' : 'LearnVow 7-day refund policy for ebooks, manual TrxID payments, subscriptions, and local print orders.',
                'updated' => '2026-11-30',
                'sections' => [
                    [
                        'heading' => $isBn ? '৭ দিনের রিফান্ড যোগ্যতা' : '7-Day Refund Eligibility',
                        'body' => $isBn
                            ? 'অর্ডার করার ৭ দিনের মধ্যে ভুল/ডুপ্লিকেট বিকাশ-নগদ ট্রান্সফার, ফাইল ত্রুটি অথবা অকার্যকর অর্ডারের জন্য রিফান্ড আবেদন করা যাবে। অনুমোদিত রিফান্ড মূল পেমেন্ট মাধ্যমে ফেরত দেওয়া হয় এবং সংশ্লিষ্ট অ্যাক্সেস বাতিল হয়।'
                            : 'Refund requests submitted within 7 calendar days of purchase for duplicate TrxID transfers, corrupted files, or unfulfilled orders are reviewed by Admin and returned via the original bKash/Nagad method (or Account Balance if paid from balance). Refunded orders revoke book/PDF entitlements.',
                    ],
                    [
                        'heading' => $isBn ? 'অ্যাকাউন্ট ব্যালেন্স ও প্রিন্ট কপি' : 'Account Balance & Damaged Print Copies',
                        'body' => $isBn
                            ? 'অ্যাকাউন্ট ব্যালেন্স থেকে নগদ উত্তোলন (ক্যাশ-আউট) করা যায় না; এটি কেবল প্ল্যাটফর্মে বই বা সাবস্ক্রিপশন কেনার জন্য। ক্ষতিগ্রস্ত প্রিন্ট কপি পেলে ৭ দিনের মধ্যে ছবি সহ জানালে বিনামূল্যে পুনঃছাপা পাঠানো হবে।'
                            : 'Account Balance is a store ledger and cannot be cashed out. If a locally printed paperback arrives damaged or misprinted, report it with photos within 7 days for a free reprint replacement.',
                    ],
                ],
            ],
            'data-deletion' => [
                'title' => $isBn ? 'ডেটা মুছে ফেলার নির্দেশনা (User Data Deletion)' : 'User Data Deletion Instructions',
                'meta' => $isBn
                    ? 'LearnVow ওয়েবসাইট, Facebook Messenger ও WhatsApp অ্যাসিস্ট্যান্ট থেকে আপনার ব্যক্তিগত ডেটা মুছে ফেলার নিয়ম।'
                    : 'How to unlink your account and request permanent deletion of LearnVow website, Messenger, and WhatsApp bot data.',
                'updated' => '2026-12-30',
                'sections' => [
                    [
                        'heading' => $isBn ? '১. মেসেঞ্জার / হোয়াটসঅ্যাপ লিংক তাৎক্ষণিক বাতিল করুন' : '1. Unlink Messenger or WhatsApp Immediately',
                        'body' => $isBn
                            ? 'যেকোনো সময় আমাদের LearnVow Facebook Messenger বা WhatsApp চ্যাটে "unlink account" বা "আমার অ্যাকাউন্ট ডিসকানেক্ট করুন" লিখলে আপনার চ্যাট সেশন থেকে LearnVow অ্যাকাউন্টের সংযোগ তাৎক্ষণিকভাবে বিচ্ছিন্ন হয়ে যাবে।'
                            : 'Send "unlink account" anytime inside the LearnVow Facebook Messenger or WhatsApp chat to immediately remove the verified link between your messaging profile and your LearnVow account.',
                    ],
                    [
                        'heading' => $isBn ? '২. চ্যাট ইতিহাস ও অ্যাকাউন্ট ডেটা মুছে ফেলার আবেদন' : '2. Request Permanent Deletion of Chat & Account Data',
                        'body' => $isBn
                            ? 'আপনার সম্পূর্ণ অ্যাকাউন্ট মুছতে লগইন করে /account/profile পেজের "Delete Account" অপশন ব্যবহার করুন। শুধু Messenger/WhatsApp চ্যাট ইতিহাস ও মেটাডাটা মুছতে চাইলে নিবন্ধিত ফোন নম্বর বা ইমেইলসহ support@vynixcore.top-এ "Data Deletion Request" লিখে ইমেইল করুন। আমরা ৪৮ ঘণ্টার মধ্যে আপনার সব নন-আর্থিক ডেটা মুছে নিশ্চিত করব।'
                            : 'To delete your entire LearnVow account, sign in and use the Delete Account control under /account/profile. To request removal of Messenger/WhatsApp chat transcripts and bot metadata, email support@vynixcore.top with subject "Data Deletion Request" and your account email/phone. Non-statutory data is permanently erased within 48 hours (payment audit ledgers are retained only as required by law).',
                    ],
                ],
            ],
            default => [
                'title' => __('launch.legal.copyright_title'),
                'meta' => $isBn ? 'LearnVow-তে কপিরাইট লঙ্ঘনের অভিযোগ ও ৪৮ ঘণ্টার মধ্যে দ্রুত টেকডাউন প্রক্রিয়া।' : 'Report copyright infringement on LearnVow with guaranteed 48-hour takedown SLA tracking.',
                'updated' => '2026-11-30',
                'sections' => [
                    [
                        'heading' => $isBn ? '৪৮ ঘণ্টার টেকডাউন প্রতিশ্রুতি (SLA)' : '48-Hour Takedown SLA',
                        'body' => $isBn
                            ? 'কোনো বই বা রিভিউ কপিরাইট লঙ্ঘন করলে প্রমাণসহ অভিযোগ জমা দিন। আমাদের মডারেশন টিম ৪৮ ঘণ্টার মধ্যে যাচাই করে বইটি সাময়িকভাবে লুকিয়ে রাখবে এবং অডিট লগে প্রতিটি পদক্ষেপ সংরক্ষণ করবে।'
                            : 'Rights holders can report suspected copyright infringement with supporting evidence. LearnVow tracks every takedown report on a strict 48-hour SLA: our Support/Admin team temporarily hides disputed content pending verification and logs every decision in immutable audit logs.',
                    ],
                    [
                        'heading' => $isBn ? 'অভিযোগ পাঠানোর তথ্য' : 'How to Submit a Takedown Notice',
                        'body' => $isBn
                            ? 'বইয়ের লিংক, স্বত্বের প্রমাণ এবং আপনার যোগাযোগের তথ্যসহ copyright@vynixcore.top-এ ইমেইল করুন অথবা লগইন করে বইয়ের পেজ থেকে রিপোর্ট করুন।'
                            : 'Include the LearnVow book URL, proof of ownership or written assignment, and contact details via copyright@vynixcore.top or submit a report directly from your LearnVow account.',
                    ],
                ],
            ],
        };
    }
}
