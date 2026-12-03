<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\Banner;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\Device;
use App\Models\Follow;
use App\Models\Highlight;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Payment;
use App\Models\PdfDownload;
use App\Models\PrintEdition;
use App\Models\PrintOrder;
use App\Models\ReadingProgress;
use App\Models\Report;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPlan;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LearnVowSampleSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() && ! filter_var(env('ALLOW_PRODUCTION_SAMPLE_SEED', false), FILTER_VALIDATE_BOOL)) {
            $this->command?->warn('Skipped LearnVowSampleSeeder in production. Set ALLOW_PRODUCTION_SAMPLE_SEED=true to explicitly seed sample catalogue.');

            return;
        }

        $demoPassword = Hash::make(env('DEMO_SEED_PASSWORD', Str::random(24)));

        $superAdmin = User::role('super-admin')->first();

        // 1. Seed 1 Admin account (+ Reader base role)
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@learnvow.test'],
            [
                'name' => 'LearnVow Operations Admin',
                'phone' => '+8801711000001',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]
        );
        $admin->syncRoles(['admin', 'reader']);

        // Optional print partner account for sample print order assignment
        $printPartner = User::query()->firstOrCreate(
            ['email' => 'press@learnvow.test'],
            [
                'name' => 'Dhaka Print Press Partner',
                'phone' => '+8801711000009',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]
        );
        $printPartner->syncRoles(['print-partner']);

        // 2. Seed Categories & Tags
        $categorySpecs = [
            ['name' => 'বাংলা সাহিত্য', 'name_en' => 'Bangla Literature', 'slug' => 'bangla-literature', 'description' => 'চিরায়ত ও আধুনিক বাংলা উপন্যাস, গল্প এবং কবিতার সম্ভার।', 'description_en' => 'Classic and contemporary Bangla novels, short stories, and poetry.', 'sort_order' => 1],
            ['name' => 'বিসিএস ও পরীক্ষা প্রস্তুতি', 'name_en' => 'BCS & Exam Prep', 'slug' => 'bcs-exam-prep', 'description' => 'বিসিএস, বিশ্ববিদ্যালয় ভর্তি ও চাকরির পরীক্ষার নির্ভরযোগ্য গাইড।', 'description_en' => 'Structured preparation guides for BCS, university admission, and job exams.', 'sort_order' => 2],
            ['name' => 'প্রযুক্তি ও প্রোগ্রামিং', 'name_en' => 'Tech & Programming', 'slug' => 'tech-programming', 'description' => 'বাংলা ও ইংরেজিতে সফটওয়্যার ইঞ্জিনিয়ারিং ও প্রোগ্রামিং বই।', 'description_en' => 'Practical software engineering and programming handbooks in Bangla and English.', 'sort_order' => 3],
            ['name' => 'আত্মোন্নয়ন', 'name_en' => 'Self-Development', 'slug' => 'self-development', 'description' => 'মনোযোগ, অভ্যাস গঠন ও ব্যক্তিগত দক্ষতা উন্নয়নের বই।', 'description_en' => 'Books on deep focus, habits, and lifelong personal growth.', 'sort_order' => 4],
            ['name' => 'ইতিহাস ও সংস্কৃতি', 'name_en' => 'History & Culture', 'slug' => 'history-culture', 'description' => 'বাংলার ইতিহাস, ঐতিহ্য এবং সমাজ-সংস্কৃতি বিষয়ক গ্রন্থ।', 'description_en' => 'History, heritage, and cultural studies of Bengal and beyond.', 'sort_order' => 5],
        ];

        $categories = [];
        foreach ($categorySpecs as $spec) {
            $categories[$spec['slug']] = Category::query()->firstOrCreate(
                ['slug' => $spec['slug']],
                $spec + ['is_active' => true]
            );
        }

        $tagSpecs = [
            ['name' => 'পাবলিক ডোমেইন', 'name_en' => 'Public Domain', 'slug' => 'public-domain'],
            ['name' => 'বেস্টসেলার', 'name_en' => 'Bestseller', 'slug' => 'bestseller'],
            ['name' => 'অডিওবুক', 'name_en' => 'Audiobook', 'slug' => 'audiobook'],
            ['name' => 'বিসিএস', 'name_en' => 'BCS', 'slug' => 'bcs'],
            ['name' => 'বাংলা ক্লাসিক', 'name_en' => 'Bangla Classic', 'slug' => 'bangla-classic'],
            ['name' => 'প্রিন্ট উপলব্ধ', 'name_en' => 'Print Available', 'slug' => 'print-available'],
        ];

        $tags = [];
        foreach ($tagSpecs as $spec) {
            $tags[$spec['slug']] = Tag::query()->firstOrCreate(['slug' => $spec['slug']], $spec);
        }

        // 3. Seed 2 Approved Authors (add-on role on Reader accounts)
        $authorUser1 = User::query()->firstOrCreate(
            ['email' => 'classics@learnvow.test'],
            [
                'name' => 'Bangla Classics Archive',
                'phone' => '+8801711000011',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]
        );
        $authorUser1->syncRoles(['reader', 'author']);

        $author1 = Author::query()->firstOrCreate(
            ['user_id' => $authorUser1->id],
            [
                'pen_name' => 'চিরায়ত বাংলা সংগ্রহ',
                'pen_name_en' => 'Bangla Classics Archive',
                'slug' => 'bangla-classics-archive',
                'bio' => 'বাংলা সাহিত্যের কালজয়ী পাবলিক-ডোমেইন গ্রন্থগুলোর নির্ভুল ডিজিটাল সংস্করণ।',
                'bio_en' => 'Curated digital editions of timeless public-domain Bangla literature.',
                'type' => 'publisher',
                'status' => 'approved',
                'revenue_share_pct' => 80,
                'website_url' => 'https://learnvow.com/authors/bangla-classics-archive',
                'social_links' => ['website' => 'https://learnvow.com'],
                'nid_number' => '19901234567890123',
                'bkash_number' => '01711000011',
                'bank_account_name' => 'Bangla Classics Archive',
                'bank_account_number' => '1101000234567',
                'bank_name' => 'BRAC Bank',
                'bank_branch' => 'Gulshan',
                'bank_routing_number' => '060261726',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(30),
            ]
        );

        $authorUser2 = User::query()->firstOrCreate(
            ['email' => 'tanvir.author@learnvow.test'],
            [
                'name' => 'Tanvir Ahmed',
                'phone' => '+8801711000012',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]
        );
        $authorUser2->syncRoles(['reader', 'author']);

        $author2 = Author::query()->firstOrCreate(
            ['user_id' => $authorUser2->id],
            [
                'pen_name' => 'তানভীর আহমেদ',
                'pen_name_en' => 'Tanvir Ahmed',
                'slug' => 'tanvir-ahmed',
                'bio' => 'প্রযুক্তি, পরীক্ষা প্রস্তুতি ও সমকালীন বাংলা কথাসাহিত্যের লেখক।',
                'bio_en' => 'Author of contemporary Bangla fiction, exam prep guides, and software handbooks.',
                'type' => 'author',
                'status' => 'approved',
                'revenue_share_pct' => 80,
                'website_url' => 'https://learnvow.com/authors/tanvir-ahmed',
                'social_links' => ['facebook' => 'https://facebook.com/tanvir.learnvow'],
                'nid_number' => '19949876543210987',
                'bkash_number' => '01711000012',
                'bank_account_name' => 'Tanvir Ahmed',
                'bank_account_number' => '2050123456789',
                'bank_name' => 'Dutch-Bangla Bank',
                'bank_branch' => 'Dhanmondi',
                'bank_routing_number' => '090261188',
                'approved_by' => $admin->id,
                'approved_at' => now()->subDays(20),
            ]
        );

        // 4. Seed 12 Books (4 public-domain classics + 2 free modern + 6 paid mix)
        $bookSpecs = [
            // 4 Public-domain classics (free)
            [
                'author' => $author1, 'category' => 'bangla-literature',
                'title' => 'গীতাঞ্জলি', 'title_en' => 'Gitanjali', 'slug' => 'gitanjali',
                'description' => 'রবীন্দ্রনাথ ঠাকুরের অমর কাব্যগ্রন্থ গীতাঞ্জলি — বাংলা সাহিত্যের চিরন্তন সম্পদ।',
                'description_en' => 'Rabindranath Tagore\'s timeless poetry collection Gitanjali in a clean Bengali edition.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => true, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 164, 'published_year' => 1910, 'has_audiobook' => true,
                'bd_pod' => true, 'print_pdf' => false, 'tags' => ['public-domain', 'bangla-classic', 'audiobook'],
            ],
            [
                'author' => $author1, 'category' => 'history-culture',
                'title' => 'বিষাদ-সিন্ধু', 'title_en' => 'Bishad Sindhu', 'slug' => 'bishad-sindhu',
                'description' => 'মীর মশাররফ হোসেনের ঐতিহাসিক মহাকাব্যিক উপন্যাস বিষাদ-সিন্ধু।',
                'description_en' => 'Mir Mosharraf Hossain\'s classic historical epic novel Bishad Sindhu.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => true, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 380, 'published_year' => 1885, 'has_audiobook' => false,
                'bd_pod' => true, 'print_pdf' => false, 'tags' => ['public-domain', 'bangla-classic'],
            ],
            [
                'author' => $author1, 'category' => 'bangla-literature',
                'title' => 'দেবদাস', 'title_en' => 'Devdas', 'slug' => 'devdas',
                'description' => 'শরৎচন্দ্র চট্টোপাধ্যায়ের কালজয়ী প্রেমের উপন্যাস দেবদাস।',
                'description_en' => 'Sarat Chandra Chattopadhyay\'s iconic classic Bangla novel Devdas.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => true, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 142, 'published_year' => 1917, 'has_audiobook' => false,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['public-domain', 'bangla-classic'],
            ],
            [
                'author' => $author1, 'category' => 'bangla-literature',
                'title' => 'পদ্মরাগ', 'title_en' => 'Padmarag', 'slug' => 'padmarag',
                'description' => 'বেগম রোকেয়া সাখাওয়াত হোসেনের নারী জাগরণমূলক চিরায়ত উপন্যাস।',
                'description_en' => 'Begum Rokeya Sakhawat Hossain\'s landmark classic novel Padmarag.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => true, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 128, 'published_year' => 1924, 'has_audiobook' => false,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['public-domain', 'bangla-classic'],
            ],
            // 2 Free modern originals
            [
                'author' => $author2, 'category' => 'tech-programming',
                'title' => 'বাংলায় প্রোগ্রামিংয়ের হাতেখড়ি', 'title_en' => 'Intro to Programming in Bangla', 'slug' => 'intro-to-programming-in-bangla',
                'description' => 'নতুন শিক্ষার্থীদের জন্য সহজ বাংলায় প্রোগ্রামিং ও লজিক শেখার ফ্রি ইবুক।',
                'description_en' => 'Beginner-friendly free guide to programming logic and fundamentals in Bangla.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => false, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 118, 'published_year' => 2025, 'has_audiobook' => false,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['bestseller'],
            ],
            [
                'author' => $author2, 'category' => 'bcs-exam-prep',
                'title' => 'বিসিএস প্রিলিমিনারি শর্ট নোটস', 'title_en' => 'BCS Preliminary Short Notes', 'slug' => 'bcs-preliminary-short-notes',
                'description' => 'বিসিএস প্রিলিমিনারি পরীক্ষার দ্রুত রিভিশনের জন্য বাছাইকৃত নোটস।',
                'description_en' => 'Concise quick-revision notes covering core BCS Preliminary subjects.',
                'price_bdt' => 0, 'is_free' => true, 'is_public_domain' => false, 'is_subscription_included' => false,
                'sample_percent' => 100, 'page_count' => 96, 'published_year' => 2026, 'has_audiobook' => false,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['bcs'],
            ],
            // 6 Paid books (integer poisha)
            [
                'author' => $author2, 'category' => 'bangla-literature',
                'title' => 'ঢাকায় এক বিকেল', 'title_en' => 'An Afternoon in Dhaka', 'slug' => 'an-afternoon-in-dhaka',
                'description' => 'পুরান ঢাকা ও আধুনিক ঢাকার মানুষের জীবনঘনিষ্ঠ গল্পের সংকলন।',
                'description_en' => 'Interwoven stories of life, rain, and friendship across Old and New Dhaka.',
                'price_bdt' => 15000, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 10, 'page_count' => 210, 'published_year' => 2026, 'has_audiobook' => true,
                'bd_pod' => true, 'print_pdf' => true, 'tags' => ['bestseller', 'audiobook', 'print-available'],
            ],
            [
                'author' => $author2, 'category' => 'tech-programming',
                'title' => 'সহজ লারাভেল ও এপিআই আর্কিটেকচার', 'title_en' => 'Practical Laravel & API Architecture', 'slug' => 'practical-laravel-api-architecture',
                'description' => 'বাস্তব প্রজেক্টের উদাহরণসহ লারাভেল, সার্ভিস লেয়ার ও এপিআই ডিজাইনের পূর্ণাঙ্গ বই।',
                'description_en' => 'Hands-on guide to clean Laravel service layers, Sanctum APIs, and production scaling.',
                'price_bdt' => 25000, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 15, 'page_count' => 320, 'published_year' => 2026, 'has_audiobook' => false,
                'bd_pod' => true, 'print_pdf' => true, 'tags' => ['bestseller', 'print-available'],
            ],
            [
                'author' => $author2, 'category' => 'self-development',
                'title' => 'মনোযোগের বিজ্ঞান', 'title_en' => 'The Science of Deep Focus', 'slug' => 'the-science-of-deep-focus',
                'description' => 'ডিজিটাল ব্যস্ততার যুগে গভীর মনোযোগ ও কার্যকর পড়ার অভ্যাস গড়ার কৌশল।',
                'description_en' => 'Evidence-backed habits for building deep focus and distraction-free study.',
                'price_bdt' => 12000, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 10, 'page_count' => 185, 'published_year' => 2025, 'has_audiobook' => true,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['audiobook'],
            ],
            [
                'author' => $author1, 'category' => 'history-culture',
                'title' => 'সুন্দরবনের গল্প', 'title_en' => 'Tales of the Sundarbans', 'slug' => 'tales-of-the-sundarbans',
                'description' => 'সুন্দরবনের প্রকৃতি, মৌয়াল-বাওয়ালিদের জীবন ও লোককথার রোমাঞ্চকর বিবরণ।',
                'description_en' => 'Folklore, river journeys, and ecology from the heart of the Sundarbans.',
                'price_bdt' => 9900, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 10, 'page_count' => 176, 'published_year' => 2025, 'has_audiobook' => false,
                'bd_pod' => true, 'print_pdf' => false, 'tags' => ['print-available'],
            ],
            [
                'author' => $author2, 'category' => 'bcs-exam-prep',
                'title' => 'বিসিএস লিখিত পূর্ণাঙ্গ গাইড', 'title_en' => 'BCS Written Complete Guide', 'slug' => 'bcs-written-complete-guide',
                'description' => 'বিগত বছরের প্রশ্ন বিশ্লেষণ ও মডেল উত্তরসহ বিসিএস লিখিত পরীক্ষার পূর্ণাঙ্গ প্রস্তুতি।',
                'description_en' => 'Comprehensive BCS written exam guide with past-paper analysis and model answers.',
                'price_bdt' => 22000, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 10, 'page_count' => 410, 'published_year' => 2026, 'has_audiobook' => false,
                'bd_pod' => true, 'print_pdf' => true, 'tags' => ['bcs', 'bestseller', 'print-available'],
            ],
            [
                'author' => $author1, 'category' => 'bangla-literature',
                'title' => 'বাংলা কবিতার আধুনিক ধারা', 'title_en' => 'Modern Currents of Bangla Poetry', 'slug' => 'modern-currents-of-bangla-poetry',
                'description' => 'বিংশ ও একবিংশ শতাব্দীর বাংলা কবিতার বিবর্তন এবং নির্বাচিত বিশ্লেষণ।',
                'description_en' => 'Critical essays tracing modern Bangla poetry across the 20th and 21st centuries.',
                'price_bdt' => 18000, 'is_free' => false, 'is_public_domain' => false, 'is_subscription_included' => true,
                'sample_percent' => 10, 'page_count' => 240, 'published_year' => 2026, 'has_audiobook' => true,
                'bd_pod' => false, 'print_pdf' => false, 'tags' => ['audiobook'],
            ],
        ];

        $books = [];
        foreach ($bookSpecs as $index => $spec) {
            $tagSlugs = $spec['tags'];
            $author = $spec['author'];
            $categorySlug = $spec['category'];

            $book = Book::query()->firstOrCreate(
                ['slug' => $spec['slug']],
                [
                    'author_id' => $author->id,
                    'category_id' => $categories[$categorySlug]->id,
                    'title' => $spec['title'],
                    'title_en' => $spec['title_en'],
                    'description' => $spec['description'],
                    'description_en' => $spec['description_en'],
                    'sample_excerpt' => "প্রথম অধ্যায় — {$spec['title']}\n\n{$spec['description']}\n\n{$spec['description_en']}",
                    'language' => 'bn',
                    'rights_territories' => ['BD', 'GLOBAL'],
                    'price_bdt' => $spec['price_bdt'],
                    'is_free' => $spec['is_free'],
                    'is_public_domain' => $spec['is_public_domain'],
                    'is_subscription_included' => $spec['is_subscription_included'],
                    'has_audiobook' => $spec['has_audiobook'],
                    'sample_percent' => $spec['sample_percent'],
                    'page_count' => $spec['page_count'],
                    'published_year' => $spec['published_year'],
                    'status' => 'published',
                    'approved_by' => $admin->id,
                    'published_at' => now()->subDays(12 - $index),
                    'bd_pod' => $spec['bd_pod'],
                    'intl_pod' => false,
                    'print_pdf' => $spec['print_pdf'],
                    'reads_count' => 80 + ($index * 35),
                ]
            );

            $book->tags()->sync(collect($tagSlugs)->map(fn (string $slug) => $tags[$slug]->id)->all());

            BookFile::query()->firstOrCreate(
                ['book_id' => $book->id, 'type' => 'epub'],
                [
                    'disk' => 'r2',
                    'storage_path' => "books/private/{$book->slug}.epub",
                    'original_filename' => "{$book->slug}.epub",
                    'mime_type' => 'application/epub+zip',
                    'size_bytes' => 1_250_000,
                    'checksum_sha256' => hash('sha256', $book->slug),
                    'chapter_count' => 5,
                    'toc_json' => [
                        ['id' => 'ch-1', 'title' => 'অধ্যায় ১ — সূচনা', 'order' => 1],
                        ['id' => 'ch-2', 'title' => 'অধ্যায় ২ — যাত্রা', 'order' => 2],
                        ['id' => 'ch-3', 'title' => 'অধ্যায় ৩ — গভীর পাঠ', 'order' => 3],
                        ['id' => 'ch-4', 'title' => 'অধ্যায় ৪ — ভাবনা', 'order' => 4],
                        ['id' => 'ch-5', 'title' => 'অধ্যায় ৫ — উপসংহার', 'order' => 5],
                    ],
                    'is_fixed_layout' => false,
                    'is_active' => true,
                ]
            );

            $chapterTemplates = [
                1 => ['bn' => 'অধ্যায় ১ — সূচনা', 'en' => 'Chapter 1 — Opening'],
                2 => ['bn' => 'অধ্যায় ২ — যাত্রা', 'en' => 'Chapter 2 — The Journey'],
                3 => ['bn' => 'অধ্যায় ৩ — গভীর পাঠ', 'en' => 'Chapter 3 — Deep Study'],
                4 => ['bn' => 'অধ্যায় ৪ — ভাবনা ও বিশ্লেষণ', 'en' => 'Chapter 4 — Reflection'],
                5 => ['bn' => 'অধ্যায় ৫ — উপসংহার', 'en' => 'Chapter 5 — Closing Notes'],
            ];

            foreach ($chapterTemplates as $chNum => $chTitles) {
                $chHtml = sprintf(
                    '<h2>%s</h2><p>শেখার অঙ্গীকার নিয়ে %s বইটির %s শুরু হচ্ছে। %s</p><p>পুরান ঢাকার গলিতে বৃষ্টি নামলে শহরের কোলাহল কিছুটা কমে আসে, আর পাঠক নিরবচ্ছিন্ন মনোযোগ দিয়ে চিরায়ত সাহিত্যের প্রজ্ঞা ও ঐতিহ্য অনুভব করতে পারেন।</p><p>%s — Every chapter is rendered with self-hosted Bengali typography so যুক্তাক্ষর remain crisp across phones and desktops.</p>',
                    e($chTitles['bn']),
                    e($book->title),
                    e($chTitles['bn']),
                    e((string) $book->description),
                    e((string) $book->description_en)
                );

                BookChapter::query()->firstOrCreate(
                    ['book_id' => $book->id, 'chapter_number' => $chNum],
                    [
                        'title' => $chTitles['bn'],
                        'title_en' => $chTitles['en'],
                        'slug' => 'chapter-'.$chNum,
                        'content_disk' => 'r2',
                        'content_path' => "books/private/{$book->slug}/chapters/ch-{$chNum}.xhtml",
                        'content_html' => $chHtml,
                        'word_count' => 360 + ($chNum * 45),
                        'estimated_minutes' => max(2, (int) ceil((360 + ($chNum * 45)) / 180)),
                        'size_bytes' => strlen($chHtml),
                        'is_sample' => $book->is_free || $chNum === 1,
                    ]
                );
            }

            if ($book->bd_pod) {
                PrintEdition::query()->firstOrCreate(
                    ['book_id' => $book->id, 'edition_type' => 'bd_pod'],
                    [
                        'print_file_disk' => 'r2',
                        'print_file_path' => "print-masters/{$book->slug}-pod.pdf",
                        'trim_size' => '5.5x8.5',
                        'paper_type' => '80gsm Cream Offset',
                        'binding' => 'paperback',
                        'page_count' => $book->page_count,
                        'price_poisha' => max(28000, $book->price_bdt + 18000),
                        'is_active' => true,
                    ]
                );
            }

            if ($book->print_pdf) {
                PrintEdition::query()->firstOrCreate(
                    ['book_id' => $book->id, 'edition_type' => 'print_pdf'],
                    [
                        'print_file_disk' => 'r2',
                        'print_file_path' => "print-masters/{$book->slug}-licensed.pdf",
                        'trim_size' => 'A4',
                        'paper_type' => 'Personal Print PDF',
                        'binding' => 'digital',
                        'page_count' => $book->page_count,
                        'price_poisha' => $book->price_bdt + 10000,
                        'is_active' => true,
                    ]
                );
            }

            $books[$spec['slug']] = $book;
        }

        // 5. Seed Subscription Plan: LearnVow Premium ৳99/month, 7-day trial
        $premiumPlan = SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'learnvow-premium-monthly'],
            [
                'name' => 'LearnVow Premium',
                'name_bn' => 'লার্নভাউ প্রিমিয়াম',
                'description' => 'Read all paid ebooks and listen to audiobooks ad-free for ৳99/month with a 7-day free trial.',
                'price_poisha' => 9900,
                'currency' => 'BDT',
                'billing_interval' => 'month',
                'billing_interval_count' => 1,
                'trial_days' => 7,
                'grace_days' => 3,
                'is_active' => true,
                'features' => ['all_paid_ebooks', 'all_audiobooks', 'ad_free', 'sync_3_devices'],
            ]
        );

        // 6. Seed 3 Readers (Free / Pay-per-book / Premium) — all role = reader
        $freeReader = User::query()->firstOrCreate(
            ['email' => 'reader.free@learnvow.test'],
            [
                'name' => 'Nusrat Jahan',
                'phone' => '+8801711000021',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]
        );
        $freeReader->syncRoles(['reader']);

        $buyerReader = User::query()->firstOrCreate(
            ['email' => 'reader.buyer@learnvow.test'],
            [
                'name' => 'Rafiqul Islam',
                'phone' => '+8801711000022',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'bn',
                'country' => 'BD',
                'plan' => 'pay_per_book',
                'status' => 'active',
            ]
        );
        $buyerReader->syncRoles(['reader']);

        $premiumReader = User::query()->firstOrCreate(
            ['email' => 'reader.premium@learnvow.test'],
            [
                'name' => 'Sadia Rahman',
                'phone' => '+8801711000023',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
                'password' => $demoPassword,
                'locale' => 'en',
                'country' => 'BD',
                'plan' => 'premium',
                'status' => 'active',
            ]
        );
        $premiumReader->syncRoles(['reader']);

        // 7. Coupon
        $coupon = Coupon::query()->firstOrCreate(
            ['code' => 'LEARNVOW15'],
            [
                'description' => '15% launch welcome discount on single-book purchases',
                'type' => 'percent',
                'value' => 15,
                'min_order_poisha' => 10000,
                'max_discount_poisha' => 5000,
                'usage_limit' => 500,
                'per_user_limit' => 1,
                'used_count' => 1,
                'starts_at' => now()->subDays(5),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
                'created_by' => $admin->id,
            ]
        );

        // 8. Free reader entitlement + reading progress + bookmarks + wishlist
        $gitanjali = $books['gitanjali'];
        UserBook::query()->firstOrCreate(
            ['user_id' => $freeReader->id, 'book_id' => $gitanjali->id, 'source' => 'free'],
            ['granted_at' => now()->subDays(4)]
        );

        // 9. Pay-per-book reader buys 2 paid books (Order + OrderItems + verified manual Payment -> UserBooks + AuthorEarnings)
        $dhakaBook = $books['an-afternoon-in-dhaka'];
        $laravelBook = $books['practical-laravel-api-architecture'];

        $bookOrder = Order::query()->firstOrCreate(
            ['order_number' => 'LV-20261130-0001'],
            [
                'user_id' => $buyerReader->id,
                'type' => 'book',
                'subtotal_poisha' => $dhakaBook->price_bdt + $laravelBook->price_bdt,
                'discount_poisha' => 0,
                'fee_poisha' => 800,
                'total_poisha' => $dhakaBook->price_bdt + $laravelBook->price_bdt,
                'currency' => 'BDT',
                'status' => 'paid',
                'paid_at' => now()->subDays(3),
            ]
        );

        foreach ([$dhakaBook, $laravelBook] as $purchasedBook) {
            $fee = intdiv($purchasedBook->price_bdt * 2, 100); // 2% payment fee example
            $split = OrderItem::splitPoisha($purchasedBook->price_bdt, $fee, $purchasedBook->author->revenue_share_pct);

            $orderItem = OrderItem::query()->firstOrCreate(
                ['order_id' => $bookOrder->id, 'book_id' => $purchasedBook->id],
                [
                    'item_type' => 'ebook',
                    'title_snapshot' => $purchasedBook->title,
                    'quantity' => 1,
                    'unit_price_poisha' => $purchasedBook->price_bdt,
                    'gross_poisha' => $purchasedBook->price_bdt,
                    'fee_poisha' => $fee,
                    'net_poisha' => $split['net_poisha'],
                    'author_share_pct' => $purchasedBook->author->revenue_share_pct,
                    'author_share' => $split['author_share'],
                    'platform_share' => $split['platform_share'],
                ]
            );

            AuthorEarning::query()->firstOrCreate(
                ['order_item_id' => $orderItem->id],
                [
                    'author_id' => $purchasedBook->author_id,
                    'book_id' => $purchasedBook->id,
                    'source' => 'sale',
                    'period_month' => now()->format('Y-m'),
                    'gross_poisha' => $purchasedBook->price_bdt,
                    'fee_poisha' => $fee,
                    'share_pct' => $purchasedBook->author->revenue_share_pct,
                    'net_poisha' => $split['author_share'],
                    'status' => 'available',
                ]
            );
        }

        $bookPayment = Payment::query()->firstOrCreate(
            ['trx_id' => 'BKASH2026LV0001'],
            [
                'order_id' => $bookOrder->id,
                'user_id' => $buyerReader->id,
                'method' => 'manual',
                'provider' => 'bkash',
                'sender_number' => '01711000022',
                'amount_poisha' => $bookOrder->total_poisha,
                'fee_poisha' => 800,
                'currency' => 'BDT',
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(3),
            ]
        );

        // Wallet ledger entries for buyerReader
        if (! WalletTransaction::query()->where('user_id', $buyerReader->id)->exists()) {
            WalletTransaction::record(
                user: $buyerReader,
                type: 'credit_topup',
                amountPoisha: 50000,
                reference: 'NAGAD2026TOPUP01',
                description: 'Account balance top-up via verified Nagad TrxID',
                actor: $admin,
            );
            WalletTransaction::record(
                user: $buyerReader,
                type: 'debit_purchase',
                amountPoisha: -12000,
                reference: $bookOrder->order_number,
                description: 'Partial account balance usage',
                referenceModel: $bookOrder,
                actor: $buyerReader,
            );
        }

        // 10. Premium Reader Subscription + Payment + Events + Subscription Entitlement + Reading-pool Earning
        $subOrder = Order::query()->firstOrCreate(
            ['order_number' => 'LV-20261130-0002'],
            [
                'user_id' => $premiumReader->id,
                'type' => 'subscription',
                'subtotal_poisha' => $premiumPlan->price_poisha,
                'discount_poisha' => 0,
                'fee_poisha' => 200,
                'total_poisha' => $premiumPlan->price_poisha,
                'currency' => 'BDT',
                'status' => 'paid',
                'paid_at' => now()->subDays(5),
            ]
        );

        $subPayment = Payment::query()->firstOrCreate(
            ['trx_id' => 'NAGAD2026LV0002'],
            [
                'order_id' => $subOrder->id,
                'user_id' => $premiumReader->id,
                'method' => 'manual',
                'provider' => 'nagad',
                'sender_number' => '01711000023',
                'amount_poisha' => $premiumPlan->price_poisha,
                'fee_poisha' => 200,
                'currency' => 'BDT',
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(5),
            ]
        );

        $subscription = Subscription::query()->firstOrCreate(
            ['user_id' => $premiumReader->id, 'subscription_plan_id' => $premiumPlan->id],
            [
                'status' => 'active',
                'auto_renew_from_wallet' => true,
                'trial_ends_at' => now()->subDays(5),
                'starts_at' => now()->subDays(12),
                'ends_at' => now()->addDays(25),
                'latest_payment_id' => $subPayment->id,
            ]
        );

        SubscriptionEvent::query()->firstOrCreate(
            ['subscription_id' => $subscription->id, 'event_type' => 'activated'],
            [
                'user_id' => $premiumReader->id,
                'payload' => ['payment_id' => $subPayment->id, 'trx_id' => $subPayment->trx_id],
                'occurred_at' => now()->subDays(5),
            ]
        );

        $focusBook = $books['the-science-of-deep-focus'];
        UserBook::query()->firstOrCreate(
            ['user_id' => $premiumReader->id, 'book_id' => $focusBook->id, 'source' => 'subscription'],
            [
                'subscription_id' => $subscription->id,
                'granted_at' => now()->subDays(4),
                'expires_at' => $subscription->ends_at,
            ]
        );

        // Subscription-read pool earning sample (80% pool share by reading time)
        AuthorEarning::query()->firstOrCreate(
            [
                'author_id' => $focusBook->author_id,
                'book_id' => $focusBook->id,
                'source' => 'subscription_read',
                'period_month' => now()->format('Y-m'),
            ],
            [
                'gross_poisha' => 776000,
                'fee_poisha' => 0,
                'share_pct' => 80,
                'net_poisha' => 63600,
                'reading_share_bps' => 820, // 8.20%
                'status' => 'available',
            ]
        );

        // Author payout request sample (min ৳500 = 50000 poisha, Super Admin approves)
        AuthorPayout::query()->firstOrCreate(
            ['author_id' => $author2->id, 'period_month' => now()->format('Y-m')],
            [
                'amount_poisha' => 60000, // ৳600
                'method' => 'bkash',
                'destination_snapshot' => '01711000012',
                'status' => 'requested',
                'notes' => 'Monthly royalty payout request via bKash',
            ]
        );

        // 11. Devices (max 3 active per user)
        Device::query()->firstOrCreate(
            ['user_id' => $buyerReader->id, 'device_id' => 'buyer-android-01'],
            ['device_name' => 'Redmi Note 13', 'platform' => 'android', 'last_seen_at' => now()->subHours(2)]
        );
        Device::query()->firstOrCreate(
            ['user_id' => $premiumReader->id, 'device_id' => 'premium-web-01'],
            ['device_name' => 'Chrome on Windows', 'platform' => 'web', 'last_seen_at' => now()->subHour()]
        );

        // 12. Reading Progress, Bookmarks, Highlights (4 colors + notes), Reviews (with author reply)
        ReadingProgress::upsertForUserBook($freeReader->id, $gitanjali->id, [
            'cfi' => 'epubcfi(/6/6!/4/2/14:0)',
            'percent' => 18.50,
            'chapter' => 'গান ১৫',
            'page' => 30,
            'total_pages' => 164,
            'reading_seconds' => 920,
            'device_id' => 'free-web-01',
        ]);

        ReadingProgress::upsertForUserBook($buyerReader->id, $dhakaBook->id, [
            'cfi' => 'epubcfi(/6/10!/4/2/22:0)',
            'percent' => 42.85,
            'chapter' => 'অধ্যায় ৫ — বৃষ্টির বিকেল',
            'page' => 90,
            'total_pages' => 210,
            'reading_seconds' => 2450,
            'device_id' => 'buyer-android-01',
        ]);

        ReadingProgress::upsertForUserBook($premiumReader->id, $focusBook->id, [
            'cfi' => 'epubcfi(/6/8!/4/2/18:0)',
            'percent' => 26.48,
            'chapter' => 'অধ্যায় ৩ — গভীর মনোযোগ',
            'page' => 49,
            'total_pages' => 185,
            'reading_seconds' => 1840,
            'device_id' => 'premium-web-01',
        ]);

        Bookmark::query()->firstOrCreate(
            ['user_id' => $buyerReader->id, 'book_id' => $dhakaBook->id, 'cfi' => 'epubcfi(/6/10!/4/2/22:0)'],
            ['chapter' => 'অধ্যায় ৫ — বৃষ্টির বিকেল', 'page' => 90, 'label' => 'প্রিয় দৃশ্য']
        );

        Highlight::query()->firstOrCreate(
            ['user_id' => $buyerReader->id, 'book_id' => $dhakaBook->id, 'cfi_range' => 'epubcfi(/6/10!/4/2/22,/1:0,/1:64)'],
            [
                'selected_text' => 'পুরান ঢাকার গলিতে বৃষ্টি নামলে শহরের কোলাহল যেন হঠাৎ থেমে যায়।',
                'color' => 'yellow',
                'note' => 'অসাধারণ বর্ণনা — পরে উদ্ধৃতি কার্ড বানাব।',
                'chapter' => 'অধ্যায় ৫ — বৃষ্টির বিকেল',
            ]
        );

        Highlight::query()->firstOrCreate(
            ['user_id' => $premiumReader->id, 'book_id' => $focusBook->id, 'cfi_range' => 'epubcfi(/6/8!/4/2/18,/1:0,/1:58)'],
            [
                'selected_text' => 'প্রতিদিন ২৫ মিনিট নিরবচ্ছিন্ন পড়াশোনাই দীর্ঘমেয়াদে বড় পার্থক্য তৈরি করে।',
                'color' => 'green',
                'note' => 'Daily study rule to remember.',
                'chapter' => 'অধ্যায় ৩ — গভীর মনোযোগ',
            ]
        );

        Review::query()->firstOrCreate(
            ['user_id' => $buyerReader->id, 'book_id' => $dhakaBook->id],
            [
                'rating' => 5,
                'title' => 'হৃদয়ছোঁয়া গল্প ও চমৎকার বাংলা ফন্ট',
                'body' => 'মোবাইলে পড়তে দারুণ আরাম লেগেছে, যুক্তাক্ষর একেবারে পরিষ্কার।',
                'status' => 'published',
                'author_reply' => 'আপনার সুন্দর মতামতের জন্য আন্তরিক ধন্যবাদ!',
                'author_replied_at' => now()->subDay(),
                'is_verified_purchase' => true,
            ]
        );

        Review::query()->firstOrCreate(
            ['user_id' => $premiumReader->id, 'book_id' => $focusBook->id],
            [
                'rating' => 5,
                'title' => 'Practical and crisp',
                'body' => 'Clear chapters and great sync between my phone and desktop browser.',
                'status' => 'published',
                'is_verified_purchase' => true,
            ]
        );

        $dhakaBook->update(['rating_avg' => 5.00, 'rating_count' => 1]);
        $focusBook->update(['rating_avg' => 5.00, 'rating_count' => 1]);

        // 13. Wishlists, Collections, Follows
        Wishlist::query()->firstOrCreate(['user_id' => $freeReader->id, 'book_id' => $dhakaBook->id]);
        Follow::query()->firstOrCreate(['user_id' => $buyerReader->id, 'author_id' => $author2->id]);
        Follow::query()->firstOrCreate(['user_id' => $premiumReader->id, 'author_id' => $author1->id]);

        $collection = Collection::query()->firstOrCreate(
            ['slug' => 'bangla-must-read-classics'],
            [
                'user_id' => null,
                'name' => 'Bangla Must-Read Classics',
                'description' => 'Curated starter shelf of timeless public-domain Bangla classics.',
                'type' => 'curated',
                'is_public' => true,
            ]
        );
        $collection->books()->sync([
            $books['gitanjali']->id => ['sort_order' => 1],
            $books['bishad-sindhu']->id => ['sort_order' => 2],
            $books['devdas']->id => ['sort_order' => 3],
            $books['padmarag']->id => ['sort_order' => 4],
        ]);

        // 14. Print Order + Watermarked PDF Download sample
        $podEdition = PrintEdition::query()->where('book_id', $laravelBook->id)->where('edition_type', 'bd_pod')->first();
        $printMainOrder = Order::query()->firstOrCreate(
            ['order_number' => 'LV-20261130-0003'],
            [
                'user_id' => $buyerReader->id,
                'type' => 'print',
                'subtotal_poisha' => 43000,
                'discount_poisha' => 0,
                'fee_poisha' => 0,
                'total_poisha' => 49000,
                'currency' => 'BDT',
                'status' => 'paid',
                'paid_at' => now()->subDays(2),
            ]
        );

        $printOrder = PrintOrder::query()->firstOrCreate(
            ['order_id' => $printMainOrder->id, 'book_id' => $laravelBook->id],
            [
                'user_id' => $buyerReader->id,
                'print_edition_id' => $podEdition?->id,
                'type' => 'bd_pod',
                'status' => 'assigned',
                'assigned_partner_id' => $printPartner->id,
                'quantity' => 1,
                'unit_price_poisha' => 43000,
                'shipping_poisha' => 6000,
                'total_poisha' => 49000,
                'partner_cost_poisha' => 21000,
                'author_share_poisha' => 17600,
                'shipping_name' => $buyerReader->name,
                'shipping_phone' => $buyerReader->phone,
                'shipping_address' => 'House 14, Road 7, Dhanmondi',
                'shipping_city' => 'Dhaka',
                'shipping_country' => 'BD',
            ]
        );

        PdfDownload::query()->firstOrCreate(
            ['watermark_token' => 'lv-sample-pdf-token-0001'],
            [
                'user_id' => $buyerReader->id,
                'book_id' => $laravelBook->id,
                'order_id' => $bookOrder->id,
                'print_order_id' => $printOrder->id,
                'watermarked_disk' => 'r2',
                'watermarked_path' => 'watermarked-pdfs/lv-sample-pdf-token-0001.pdf',
                'download_count' => 1,
                'max_downloads' => 5,
                'last_downloaded_at' => now()->subDay(),
            ]
        );

        // 15. Operations & CMS: Report (48h SLA), Banner, Pages, AuditLog
        Report::query()->firstOrCreate(
            [
                'reportable_type' => Book::class,
                'reportable_id' => $books['bcs-written-complete-guide']->id,
                'reason' => 'copyright',
            ],
            [
                'reporter_id' => $freeReader->id,
                'reporter_name' => $freeReader->name,
                'reporter_email' => $freeReader->email,
                'details' => 'Sample copyright verification request to demonstrate 48-hour takedown SLA queue.',
                'status' => 'open',
                'sla_due_at' => now()->addHours(Report::SLA_HOURS),
            ]
        );

        Banner::query()->firstOrCreate(
            ['placement' => 'home_hero', 'sort_order' => 1],
            [
                'title' => 'Start Your 7-Day Free Trial of LearnVow Premium',
                'title_bn' => '৭ দিনের ফ্রি ট্রায়ালে শুরু করুন LearnVow Premium',
                'subtitle' => 'Read all paid ebooks and audiobooks for ৳99/month.',
                'subtitle_bn' => 'মাসে মাত্র ৳৯৯-এ সব পেইড ইবুক ও অডিওবুক পড়ুন।',
                'link_url' => '/bn',
                'is_active' => true,
            ]
        );

        $pages = [
            [
                'slug' => 'copyright-takedown',
                'title' => 'Copyright & 48-Hour Takedown Policy',
                'title_bn' => 'কপিরাইট ও ৪৮ ঘণ্টার টেকডাউন নীতিমালা',
                'body' => 'LearnVow reviews every copyright and piracy report within 48 hours and logs all takedown actions.',
                'body_bn' => 'LearnVow প্রতিটি কপিরাইট ও পাইরেসি অভিযোগ ৪৮ ঘণ্টার মধ্যে যাচাই করে এবং অডিট লগ সংরক্ষণ করে।',
                'page_type' => 'legal',
            ],
            [
                'slug' => 'payment-guide',
                'title' => 'How to Pay via bKash & Nagad (TrxID Verification)',
                'title_bn' => 'বিকাশ ও নগদে পেমেন্ট করার নিয়ম (TrxID যাচাই)',
                'body' => 'Send Money to the official LearnVow number, submit your unique TrxID, and access unlocks right after verification.',
                'body_bn' => 'অফিশিয়াল নম্বরে সেন্ড মানি করে আপনার TrxID জমা দিন; যাচাই সম্পন্ন হলেই বই বা সাবস্ক্রিপশন চালু হবে।',
                'page_type' => 'guide',
            ],
        ];

        foreach ($pages as $pageSpec) {
            Page::query()->firstOrCreate(
                ['slug' => $pageSpec['slug']],
                $pageSpec + ['is_published' => true, 'published_at' => now()]
            );
        }

        AuditLog::query()->firstOrCreate(
            ['action' => 'payment.verified', 'subject_type' => Payment::class, 'subject_id' => $bookPayment->id],
            [
                'actor_id' => $admin->id ?? $superAdmin?->id,
                'before' => ['status' => 'pending'],
                'after' => ['status' => 'verified', 'trx_id' => $bookPayment->trx_id],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'LearnVowSeeder/1.0',
                'created_at' => now()->subDays(3),
            ]
        );
    }
}
