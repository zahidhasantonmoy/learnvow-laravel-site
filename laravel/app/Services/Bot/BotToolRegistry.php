<?php

namespace App\Services\Bot;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\BotUserLink;
use App\Models\Device;
use App\Models\MfsSmsLog;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\PlatformSetting;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Services\AdminOperationsService;
use App\Services\AuthService;
use App\Services\BillingService;
use App\Services\SmsGatewayService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BotToolRegistry
{
    public function __construct(
        private readonly AdminOperationsService $admin,
        private readonly AuthService $auth,
        private readonly BillingService $billing,
        private readonly SmsGatewayService $smsGateway,
        private readonly MetaMessengerClient $messenger,
        private readonly BotGuardrailService $guardrails,
        private readonly TelegramAlertService $telegram,
    ) {}

    /**
     * Gemini function_declarations schema for all 18 LearnVow v2.0 tools.
     *
     * @return list<array<string, mixed>>
     */
    public function declarations(): array
    {
        return [
            [
                'name' => 'search_books',
                'description' => 'Search live published books on LearnVow (vynixcore.top) by title, author, topic, or Bangla keyword. Also triggers visual book cards.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => ['type' => 'STRING', 'description' => 'Search query in Bangla or English'],
                        'filter' => ['type' => 'STRING', 'description' => 'Optional filter: all, free, paid, or subscription'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'name' => 'get_trending_or_recommended_books',
                'description' => 'Get popular/trending published books (optionally by category or free/paid/subscription filter) to engage customers or offer alternatives when a book is unavailable.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'category' => ['type' => 'STRING', 'description' => 'Optional category name or slug (e.g. fiction, islamic, self-help, technology)'],
                        'filter' => ['type' => 'STRING', 'description' => 'Optional filter: all, free, paid, or subscription'],
                    ],
                ],
            ],
            [
                'name' => 'send_book_cover_preview',
                'description' => 'Send the actual book cover image from vynixcore.top to the customer in chat so they can visually confirm the exact book ("স্যার, আপনি কি এই বইটার কথাই বলছেন?").',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'book_slug' => ['type' => 'STRING', 'description' => 'Exact book slug from search_books or get_book_details'],
                    ],
                    'required' => ['book_slug'],
                ],
            ],
            [
                'name' => 'get_book_details',
                'description' => 'Get full details (price, free/paid/subscription status, author, pages, cover, sample link, audiobook/print availability) for a specific LearnVow book.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'slug_or_title' => ['type' => 'STRING', 'description' => 'Book slug or title'],
                    ],
                    'required' => ['slug_or_title'],
                ],
            ],
            [
                'name' => 'log_book_request',
                'description' => 'Log an unavailable book request when a customer asks for a book not yet published on LearnVow so the owner tracks buyer demand in Admin & Telegram.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'book_title' => ['type' => 'STRING', 'description' => 'Requested book title'],
                        'author_name' => ['type' => 'STRING', 'description' => 'Optional author name'],
                    ],
                    'required' => ['book_title'],
                ],
            ],
            [
                'name' => 'preview_coupon_for_book',
                'description' => 'OTP-LINKED ONLY: Check if a coupon code is valid for a specific book and calculate the exact discounted BDT price.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'book_slug' => ['type' => 'STRING', 'description' => 'Exact book slug'],
                        'coupon_code' => ['type' => 'STRING', 'description' => 'Coupon code typed by customer'],
                    ],
                    'required' => ['book_slug', 'coupon_code'],
                ],
            ],
            [
                'name' => 'get_pricing_and_payment_info',
                'description' => 'Get live LearnVow Premium price, trial days, bKash/Nagad Send Money numbers, and refund/author rules.',
                'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
            ],
            [
                'name' => 'get_support_contact_info',
                'description' => 'Get official LearnVow human support hours, live online/offline status, phone number, email, and ticket URL.',
                'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
            ],
            [
                'name' => 'request_account_otp',
                'description' => 'Send a 6-digit verification OTP to link an existing LearnVow account (via phone or email) OR to register a brand-new account (via BD phone).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'contact' => ['type' => 'STRING', 'description' => 'BD phone number (e.g. 017XXXXXXXX) or email address'],
                        'purpose' => ['type' => 'STRING', 'description' => 'Either link_existing or register_new'],
                    ],
                    'required' => ['contact', 'purpose'],
                ],
            ],
            [
                'name' => 'verify_otp_and_link_account',
                'description' => 'Verify the 6-digit OTP and link an EXISTING LearnVow account to this chat.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'contact' => ['type' => 'STRING', 'description' => 'Same phone or email where OTP was sent'],
                        'otp_code' => ['type' => 'STRING', 'description' => '6-digit numeric OTP'],
                    ],
                    'required' => ['contact', 'otp_code'],
                ],
            ],
            [
                'name' => 'register_new_account_with_otp',
                'description' => 'Verify phone OTP and create a BRAND-NEW LearnVow Reader account, automatically linking it to this chat.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'name' => ['type' => 'STRING', 'description' => 'Customer full name'],
                        'phone' => ['type' => 'STRING', 'description' => 'Same BD phone number where OTP was sent'],
                        'otp_code' => ['type' => 'STRING', 'description' => '6-digit numeric OTP'],
                    ],
                    'required' => ['name', 'phone', 'otp_code'],
                ],
            ],
            [
                'name' => 'unlink_my_account',
                'description' => 'Immediately disconnect the linked LearnVow account from this chat.',
                'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
            ],
            [
                'name' => 'get_my_account_summary',
                'description' => 'OTP-LINKED ONLY: View active plan, subscription expiry, Account Balance, owned books count, and active devices (x/3).',
                'parameters' => ['type' => 'OBJECT', 'properties' => (object) []],
            ],
            [
                'name' => 'diagnose_my_orders',
                'description' => 'OTP-LINKED ONLY: Inspect recent orders, manual TrxID payments, SMS gateway match/mismatch logs, and device limit to explain EXACTLY why an order is delayed or failing.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'order_number' => ['type' => 'STRING', 'description' => 'Optional order number like LV-20261230-XXXXXX'],
                    ],
                ],
            ],
            [
                'name' => 'create_order_in_chat',
                'description' => 'OTP-LINKED ONLY: Create a book purchase order, a LearnVow Premium subscription order, or start the 7-day free trial directly inside chat.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'order_type' => ['type' => 'STRING', 'description' => 'book, subscription, or free_trial'],
                        'book_slug' => ['type' => 'STRING', 'description' => 'Required when order_type is book'],
                        'coupon_code' => ['type' => 'STRING', 'description' => 'Optional coupon code for book orders'],
                    ],
                    'required' => ['order_type'],
                ],
            ],
            [
                'name' => 'submit_or_fix_payment_trx',
                'description' => 'OTP-LINKED ONLY: Submit a bKash/Nagad TrxID for a pending order (or replace a rejected/wrong TrxID) and immediately trigger SMS Gateway auto-verification.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'order_number' => ['type' => 'STRING', 'description' => 'Order number (e.g. LV-20261230-XXXXXX)'],
                        'provider' => ['type' => 'STRING', 'description' => 'bkash or nagad'],
                        'trx_id' => ['type' => 'STRING', 'description' => 'bKash or Nagad Transaction ID (TrxID)'],
                        'sender_number' => ['type' => 'STRING', 'description' => 'Optional sender bKash/Nagad number'],
                    ],
                    'required' => ['order_number', 'provider', 'trx_id'],
                ],
            ],
            [
                'name' => 'handoff_to_human',
                'description' => 'Transfer this conversation to a real human support agent, pause AI auto-replies, create a SupportTicket, alert owner on Telegram immediately, and return official support contact details.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'reason' => ['type' => 'STRING', 'description' => 'Short reason for escalation'],
                        'summary' => ['type' => 'STRING', 'description' => 'Brief summary of what the customer needs'],
                    ],
                    'required' => ['reason', 'summary'],
                ],
            ],
            [
                'name' => 'attach_action_buttons',
                'description' => 'Attach native clickable Messenger buttons inside the reply bubble ONLY when genuinely helpful (auth_prompt, premium_offer, become_author, support_help). Never call on refusals or farewells.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'preset' => ['type' => 'STRING', 'description' => 'auth_prompt, premium_offer, become_author, or support_help'],
                    ],
                    'required' => ['preset'],
                ],
            ],
            [
                'name' => 'flag_off_topic_or_end',
                'description' => 'Call with event_type=off_topic whenever customer asks something outside LearnVow (politics, general knowledge, ops probes, voice off-topic, abuse) INCLUDING the exact customer_quote (transcribe voice note if audio!), OR event_type=conversation_end when wrapping up.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'event_type' => ['type' => 'STRING', 'description' => 'off_topic or conversation_end'],
                        'severity' => ['type' => 'STRING', 'description' => 'off_topic, suspicious_manipulation, or abusive'],
                        'reason' => ['type' => 'STRING', 'description' => 'Short rule/category label'],
                        'customer_quote' => ['type' => 'STRING', 'description' => 'Exact text or spoken voice transcript of what the customer asked/said'],
                    ],
                    'required' => ['event_type'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions  Collected outbound images/cards/quick replies for Orchestrator
     * @return array<string, mixed>
     */
    public function execute(string $name, array $args, BotConversation $conversation, array &$visualActions = []): array
    {
        try {
            return match ($name) {
                'search_books' => $this->searchBooks($args, $visualActions),
                'get_trending_or_recommended_books' => $this->getTrendingBooks($args, $visualActions),
                'send_book_cover_preview' => $this->sendBookCoverPreview($args, $visualActions),
                'get_book_details' => $this->getBookDetails($args),
                'log_book_request' => $this->logBookRequest($args, $conversation, $visualActions),
                'preview_coupon_for_book' => $this->previewCoupon($args, $conversation),
                'get_pricing_and_payment_info' => $this->getPricingAndPaymentInfo($visualActions),
                'get_support_contact_info' => $this->getSupportContactInfo(),
                'request_account_otp' => $this->requestAccountOtp($args, $conversation),
                'verify_otp_and_link_account' => $this->verifyOtpAndLink($args, $conversation),
                'register_new_account_with_otp' => $this->registerNewAccountWithOtp($args, $conversation),
                'unlink_my_account' => $this->unlinkMyAccount($conversation),
                'get_my_account_summary' => $this->getMyAccountSummary($conversation),
                'diagnose_my_orders' => $this->diagnoseMyOrders($args, $conversation),
                'create_order_in_chat' => $this->createOrderInChat($args, $conversation, $visualActions),
                'submit_or_fix_payment_trx' => $this->submitOrFixPaymentTrx($args, $conversation),
                'handoff_to_human' => $this->handoffToHuman($args, $conversation, $visualActions),
                'attach_action_buttons' => $this->attachActionButtons($args, $visualActions),
                'flag_off_topic_or_end' => $this->flagOffTopicOrEnd($args, $conversation, $visualActions),
                default => ['ok' => false, 'error' => "Unknown tool: {$name}"],
            };
        } catch (Throwable $e) {
            Log::warning('Bot tool execution error', [
                'tool' => $name,
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function searchBooks(array $args, array &$visualActions): array
    {
        $queryText = trim((string) ($args['query'] ?? ''));
        $filter = strtolower(trim((string) ($args['filter'] ?? 'all')));

        $query = Book::query()->published()->with(['author:id,pen_name', 'category:id,name,name_en']);
        $this->applyCatalogFilter($query, $filter);

        if ($queryText !== '') {
            $like = '%'.$queryText.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('title', 'like', $like)
                    ->orWhere('title_en', 'like', $like)
                    ->orWhere('search_aliases', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('author', fn ($aq) => $aq->where('pen_name', 'like', $like));
            });
        }

        $books = $query->orderByDesc('reads_count')->limit(5)->get();
        $formatted = $this->formatBooks($books);

        if ($formatted !== []) {
            $visualActions['book_cards'] = $formatted;
            $visualActions['quick_replies'] = [
                ['title' => 'ফ্রি স্যাম্পল পড়ুন', 'payload' => 'ফ্রি স্যাম্পল কিভাবে পড়বো?'],
                ['title' => 'Premium (৳৯৯)', 'payload' => 'LearnVow Premium এর দাম কত?'],
                ['title' => 'অন্য বই খুঁজুন', 'payload' => 'জনপ্রিয় বই দেখান'],
            ];
        }

        return [
            'ok' => true,
            'count' => count($formatted),
            'books' => $formatted,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function getTrendingBooks(array $args, array &$visualActions): array
    {
        $category = trim((string) ($args['category'] ?? ''));
        $filter = strtolower(trim((string) ($args['filter'] ?? 'all')));

        $query = Book::query()->published()->with(['author:id,pen_name', 'category:id,name,name_en']);
        $this->applyCatalogFilter($query, $filter);

        if ($category !== '') {
            $like = '%'.$category.'%';
            $query->whereHas('category', function ($cq) use ($like, $category): void {
                $cq->where('slug', $category)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('name_en', 'like', $like);
            });
        }

        $books = $query->orderByDesc('reads_count')->limit(4)->get();
        $formatted = $this->formatBooks($books);

        if ($formatted !== []) {
            $visualActions['book_cards'] = $formatted;
            $visualActions['quick_replies'] = [
                ['title' => 'ফ্রি বই দেখুন', 'payload' => 'ফ্রি বই দেখুন'],
                ['title' => 'Premium (৳৯৯)', 'payload' => 'LearnVow Premium এর দাম কত?'],
                ['title' => 'অর্ডার চেক', 'payload' => 'আমি আমার অর্ডার চেক করতে চাই'],
            ];
        }

        return [
            'ok' => true,
            'count' => count($formatted),
            'books' => $formatted,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function sendBookCoverPreview(array $args, array &$visualActions): array
    {
        $slug = trim((string) ($args['book_slug'] ?? ''));
        $book = Book::query()
            ->published()
            ->with(['author:id,pen_name'])
            ->where('slug', $slug)
            ->first();

        if ($book === null) {
            return ['ok' => false, 'error' => 'Book not found for cover preview. Call search_books first.'];
        }

        $covers = $book->coverUrls();
        $coverUrl = $covers['detail'] ?? $covers['card'] ?? $covers['thumb'] ?? null;
        $baseUrl = $this->siteUrl();
        $priceLabel = $book->is_free ? 'Free' : '৳'.number_format(((int) $book->price_bdt) / 100, 0);

        if ($coverUrl && str_starts_with($coverUrl, 'https://')) {
            $visualActions['images'][] = [
                'url' => $coverUrl,
                'caption' => "{$book->title} ({$priceLabel}) — {$baseUrl}/bn/books/{$book->slug}",
            ];
        }

        $visualActions['action_buttons'] = $book->is_free
            ? [
                ['type' => 'web_url', 'title' => 'এখনই ফ্রি পড়ুন', 'url' => "{$baseUrl}/reader/{$book->slug}"],
                ['type' => 'web_url', 'title' => 'EPUB ডাউনলোড', 'url' => "{$baseUrl}/books/{$book->slug}/download-free"],
            ]
            : [
                ['type' => 'postback', 'title' => 'এখনই অর্ডার করুন', 'payload' => "{$book->slug} বইটি অর্ডার করতে চাই"],
                ['type' => 'web_url', 'title' => 'ফ্রি স্যাম্পল পড়ুন', 'url' => "{$baseUrl}/reader/{$book->slug}"],
                ['type' => 'postback', 'title' => 'Premium (৳৯৯/মাস)', 'payload' => 'LearnVow Premium সম্পর্কে জানতে চাই'],
            ];

        return [
            'ok' => true,
            'cover_queued' => ! empty($coverUrl),
            'cover_url' => $coverUrl,
            'title' => $book->title,
            'author' => $book->author?->pen_name,
            'price_bdt' => $priceLabel,
            'url' => "{$baseUrl}/bn/books/{$book->slug}",
            'sample_reader_url' => "{$baseUrl}/reader/{$book->slug}",
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function logBookRequest(array $args, BotConversation $conversation, array &$visualActions): array
    {
        $title = mb_substr(trim((string) ($args['book_title'] ?? '')), 0, 160);
        $author = mb_substr(trim((string) ($args['author_name'] ?? '')), 0, 120);
        if ($title === '') {
            return ['ok' => false, 'error' => 'book_title is required.'];
        }

        $linkedUser = $conversation->linkedUser();
        if (Schema::hasTable('support_tickets')) {
            $ticket = SupportTicket::query()->create([
                'user_id' => $linkedUser?->id,
                'requester_name' => $linkedUser?->name ?: ($conversation->customer_name ?: 'Chat Reader'),
                'requester_email' => $linkedUser?->email ?: ($linkedUser?->phone ?: "{$conversation->channel}:{$conversation->external_user_id}"),
                'subject' => '[Book Request] '.$title.($author !== '' ? " — {$author}" : ''),
                'status' => 'open',
                'last_replied_by' => $linkedUser?->id,
                'last_replied_at' => now(),
            ]);

            SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $linkedUser?->id,
                'sender_role' => $linkedUser ? 'reader' : 'guest',
                'body' => "Requested unavailable book via {$conversation->channel} (Conv #{$conversation->id}).\nTitle: {$title}\nAuthor: ".($author !== '' ? $author : 'Unknown'),
                'is_internal' => false,
            ]);
        }

        $this->telegram->notifyBookRequest($conversation, $title, $author !== '' ? $author : null);

        $visualActions['quick_replies'] = [
            ['title' => 'জনপ্রিয় বই দেখুন', 'payload' => 'জনপ্রিয় বই দেখান'],
            ['title' => 'ফ্রি বই দেখুন', 'payload' => 'ফ্রি বই দেখুন'],
            ['title' => 'Premium (৳৯৯)', 'payload' => 'LearnVow Premium এর দাম কত?'],
        ];

        return [
            'ok' => true,
            'logged' => true,
            'book_title' => $title,
            'message' => 'Book request logged for the LearnVow team.',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function previewCoupon(array $args, BotConversation $conversation): array
    {
        $user = $conversation->linkedUser();
        if ($user === null) {
            return ['ok' => false, 'error' => 'AUTH_REQUIRED: Please verify your LearnVow account with OTP first to validate coupons.'];
        }

        $book = Book::query()->published()->where('slug', trim((string) ($args['book_slug'] ?? '')))->first();
        if ($book === null) {
            return ['ok' => false, 'error' => 'Book not found.'];
        }

        $preview = $this->billing->previewCouponForBook($user, $book, trim((string) ($args['coupon_code'] ?? '')));

        return ['ok' => true, 'coupon_preview' => $preview];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function getBookDetails(array $args): array
    {
        $key = trim((string) ($args['slug_or_title'] ?? ''));
        $baseUrl = $this->siteUrl();

        $book = Book::query()
            ->published()
            ->with(['author:id,pen_name', 'category:id,name,name_en'])
            ->where(function ($q) use ($key): void {
                $q->where('slug', $key)
                    ->orWhere('title', 'like', "%{$key}%")
                    ->orWhere('title_en', 'like', "%{$key}%");
            })
            ->first();

        if ($book === null) {
            return ['ok' => false, 'error' => 'Book not found in published catalog.'];
        }

        $covers = $book->coverUrls();

        return [
            'ok' => true,
            'book' => [
                'title' => $book->title,
                'title_en' => $book->title_en,
                'slug' => $book->slug,
                'author' => $book->author?->pen_name,
                'category' => $book->category?->name_en ?: $book->category?->name,
                'language' => $book->language,
                'page_count' => $book->page_count,
                'is_free' => (bool) $book->is_free,
                'is_public_domain' => (bool) $book->is_public_domain,
                'price_bdt' => $book->is_free ? 'Free' : '৳'.number_format(((int) $book->price_bdt) / 100, 0),
                'subscription_included' => (bool) $book->is_subscription_included,
                'has_audiobook' => (bool) $book->has_audiobook,
                'bd_pod_available' => (bool) $book->bd_pod,
                'print_pdf_available' => (bool) $book->print_pdf,
                'cover_url' => $covers['card'] ?? $covers['detail'] ?? $covers['thumb'] ?? null,
                'url' => "{$baseUrl}/bn/books/{$book->slug}",
                'sample_reader_url' => "{$baseUrl}/reader/{$book->slug}",
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getPricingAndPaymentInfo(array &$visualActions = []): array
    {
        $settings = $this->admin->currentSettings();
        $baseUrl = $this->siteUrl();

        $visualActions['action_buttons'] = [
            ['type' => 'postback', 'title' => '৭ দিন ফ্রি ট্রায়াল', 'payload' => 'আমি ৭ দিনের ফ্রি ট্রায়াল শুরু করতে চাই'],
            ['type' => 'postback', 'title' => '৳৯৯ সাবস্ক্রাইব', 'payload' => 'আমি LearnVow Premium সাবস্ক্রাইব করতে চাই'],
            ['type' => 'web_url', 'title' => 'প্রিমিয়াম বই দেখুন', 'url' => "{$baseUrl}/en/books?filter=subscription"],
        ];

        return [
            'ok' => true,
            'premium_plan' => [
                'name' => 'LearnVow Premium',
                'price_bdt' => '৳'.number_format(((int) $settings['premium_monthly_poisha']) / 100, 0).'/month',
                'trial_days' => (int) $settings['trial_days'],
                'subscribe_url' => "{$baseUrl}/subscription",
            ],
            'manual_payment_accounts' => [
                'bkash_send_money_personal' => (string) $settings['bkash_number'],
                'nagad_send_money_personal' => (string) $settings['nagad_number'],
            ],
            'refund_window_days' => (int) $settings['refund_window_days'],
            'author_share_pct' => (int) $settings['default_author_share_pct'],
            'min_author_payout_bdt' => '৳'.number_format(((int) $settings['min_payout_poisha']) / 100, 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getSupportContactInfo(): array
    {
        $baseUrl = $this->siteUrl();

        return [
            'ok' => true,
            'online_now' => $this->guardrails->isSupportOnlineNow(),
            'hours_bn' => $this->settingOrConfig('bot_support_hours_bn', 'bot.support.hours_bn'),
            'hours_en' => $this->settingOrConfig('bot_support_hours_en', 'bot.support.hours_en'),
            'phone' => $this->settingOrConfig('bot_support_phone', 'bot.support.phone'),
            'email' => $this->settingOrConfig('bot_support_email', 'bot.support.email'),
            'support_ticket_url' => "{$baseUrl}/support",
            'contact_page_url' => "{$baseUrl}/en/contact",
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function requestAccountOtp(array $args, BotConversation $conversation): array
    {
        $rawContact = trim((string) ($args['contact'] ?? ''));
        $purpose = strtolower(trim((string) ($args['purpose'] ?? 'link_existing')));

        $rateKey = "bot:otp:{$conversation->channel}:{$conversation->external_user_id}";
        if (RateLimiter::tooManyAttempts($rateKey, 4)) {
            return ['ok' => false, 'error' => 'Too many OTP requests. Please wait a few minutes and try again.'];
        }
        RateLimiter::hit($rateKey, 600);

        if (filter_var($rawContact, FILTER_VALIDATE_EMAIL)) {
            if ($purpose === 'register_new') {
                return ['ok' => false, 'error' => 'New account registration inside chat requires a valid Bangladeshi phone number (01XXXXXXXXX).'];
            }

            $user = User::query()->where('email', mb_strtolower($rawContact))->first();
            if ($user === null) {
                return ['ok' => false, 'error' => 'No LearnVow account found with this email. Offer phone registration instead.'];
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put($this->emailOtpKey($conversation, mb_strtolower($rawContact)), Hash::make($code), now()->addMinutes(15));
            $this->sendEmailOtp($user, $code);

            return [
                'ok' => true,
                'channel' => 'email',
                'contact' => mb_strtolower($rawContact),
                'message' => 'A 6-digit verification code has been sent to your email. Please reply with that code.',
            ];
        }

        $phone = PhoneNormalizer::normalize($rawContact);
        $existing = User::query()->where('phone', $phone)->first();

        if ($purpose === 'link_existing' && $existing === null) {
            return ['ok' => false, 'error' => 'No LearnVow account found for this phone number. Ask if they would like to create a new account (Name + Phone + OTP).'];
        }
        if ($purpose === 'register_new' && $existing !== null) {
            return ['ok' => false, 'error' => 'An account already exists with this phone number. Switch to link_existing OTP flow.'];
        }

        $this->auth->requestOtp($phone, null, 'auth');

        return [
            'ok' => true,
            'channel' => 'sms',
            'contact' => $phone,
            'message' => 'A 6-digit OTP has been queued to your phone via LearnVow SMS Gateway. Please reply with that 6-digit code.',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function verifyOtpAndLink(array $args, BotConversation $conversation): array
    {
        $rawContact = trim((string) ($args['contact'] ?? ''));
        $code = preg_replace('/\D+/', '', trim((string) ($args['otp_code'] ?? ''))) ?: '';

        if (strlen($code) !== 6) {
            return ['ok' => false, 'error' => 'Please enter a valid 6-digit OTP code.'];
        }

        if (filter_var($rawContact, FILTER_VALIDATE_EMAIL)) {
            $email = mb_strtolower($rawContact);
            $hash = Cache::get($this->emailOtpKey($conversation, $email));
            if (! is_string($hash) || ! Hash::check($code, $hash)) {
                return ['ok' => false, 'error' => 'Invalid or expired email OTP code.'];
            }
            $user = User::query()->where('email', $email)->first();
            if ($user === null) {
                return ['ok' => false, 'error' => 'Account not found.'];
            }
            Cache::forget($this->emailOtpKey($conversation, $email));
            $this->bindUserLink($conversation, $user, 'email_otp');

            return ['ok' => true, 'user_name' => $user->name, 'plan' => $user->plan, 'message' => 'Account linked successfully via Email OTP!'];
        }

        $phone = PhoneNormalizer::normalize($rawContact);
        $user = User::query()->where('phone', $phone)->first();
        if ($user === null) {
            return ['ok' => false, 'error' => 'Account not found for this phone. Use register_new_account_with_otp to create one.'];
        }

        $this->consumePhoneOtpOrFail($phone, $code);
        if ($user->phone_verified_at === null) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }
        $this->bindUserLink($conversation, $user, 'phone_otp');

        return ['ok' => true, 'user_name' => $user->name, 'plan' => $user->plan, 'message' => 'Account linked successfully via Phone OTP!'];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function registerNewAccountWithOtp(array $args, BotConversation $conversation): array
    {
        $name = trim((string) ($args['name'] ?? ''));
        $phone = PhoneNormalizer::normalize((string) ($args['phone'] ?? ''));
        $code = preg_replace('/\D+/', '', trim((string) ($args['otp_code'] ?? ''))) ?: '';

        if ($name === '' || mb_strlen($name) < 2) {
            return ['ok' => false, 'error' => 'Please provide your full name.'];
        }
        if (strlen($code) !== 6) {
            return ['ok' => false, 'error' => 'Please provide the 6-digit OTP sent to your phone.'];
        }
        if (User::query()->where('phone', $phone)->exists()) {
            return ['ok' => false, 'error' => 'An account already exists with this phone. Use verify_otp_and_link_account instead.'];
        }

        $this->consumePhoneOtpOrFail($phone, $code);

        $user = DB::transaction(function () use ($name, $phone, $conversation): User {
            $user = User::query()->create([
                'name' => mb_substr($name, 0, 120),
                'phone' => $phone,
                'locale' => $conversation->locale ?: 'bn',
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]);
            $user->forceFill(['phone_verified_at' => now()])->save();
            $user->assignRole('reader');
            if (method_exists($user, 'ensureReferralCode')) {
                $user->ensureReferralCode();
            }

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'user.registered_via_bot',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'after' => ['channel' => $conversation->channel, 'phone' => $phone],
            ]);

            return $user;
        });

        $this->bindUserLink($conversation, $user, 'chat_register');
        $this->telegram->notifySaleOrSignup(
            '🎉',
            'NEW READER SIGNUP VIA BOT',
            "Name: {$user->name}\nPhone: {$phone}\nChannel: ".ucfirst($conversation->channel)."\nConv: #{$conversation->id}"
        );
        \App\Jobs\SendMetaCapiEventJob::dispatchAfterResponse('CompleteRegistration', $user->id, 'bot_reg_'.$user->id, ['content_name' => 'Bot Registration']);

        return ['ok' => true, 'user_name' => $user->name, 'phone' => $phone, 'plan' => $user->plan, 'message' => 'New LearnVow Reader account created and linked!'];
    }

    /**
     * @return array<string, mixed>
     */
    private function unlinkMyAccount(BotConversation $conversation): array
    {
        BotUserLink::query()
            ->where('channel', $conversation->channel)
            ->where('external_user_id', $conversation->external_user_id)
            ->delete();

        $conversation->forceFill(['user_id' => null])->save();

        return ['ok' => true, 'message' => 'Your LearnVow account has been disconnected from this chat.'];
    }

    /**
     * @return array<string, mixed>
     */
    private function getMyAccountSummary(BotConversation $conversation): array
    {
        $user = $conversation->linkedUser();
        if ($user === null) {
            return ['ok' => false, 'error' => 'AUTH_REQUIRED: Please verify your LearnVow account with OTP first.'];
        }

        $balancePoisha = (int) WalletTransaction::query()->where('user_id', $user->id)->sum('amount_poisha');
        $ownedCount = UserBook::query()->where('user_id', $user->id)->active()->count();
        $activeDevices = Device::query()->where('user_id', $user->id)->count();
        $maxDevices = (int) ($this->admin->currentSettings()['drm_max_active_devices'] ?? Device::MAX_ACTIVE_DEVICES);
        $activeSub = $user->subscriptions()->whereIn('status', ['active', 'trial', 'grace'])->latest('id')->first();

        return [
            'ok' => true,
            'name' => $user->name,
            'plan' => $user->plan,
            'account_status' => $user->status,
            'phone_verified' => $user->phone_verified_at !== null,
            'email_verified' => $user->email_verified_at !== null,
            'wallet_balance_bdt' => '৳'.number_format($balancePoisha / 100, 2),
            'owned_books_count' => $ownedCount,
            'active_devices' => "{$activeDevices}/{$maxDevices}",
            'subscription' => $activeSub ? ['status' => $activeSub->status, 'ends_at' => $activeSub->ends_at?->toDateTimeString()] : null,
            'device_management_url' => $this->siteUrl().'/account/devices',
            'library_url' => $this->siteUrl().'/library',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function diagnoseMyOrders(array $args, BotConversation $conversation): array
    {
        $user = $conversation->linkedUser();
        if ($user === null) {
            return ['ok' => false, 'error' => 'AUTH_REQUIRED: Please verify your LearnVow account with OTP first.'];
        }

        $orderNumber = trim((string) ($args['order_number'] ?? ''));
        $query = Order::query()
            ->where('user_id', $user->id)
            ->with(['items.book:id,title,slug', 'payments' => fn ($q) => $q->latest('id')])
            ->latest('id');

        if ($orderNumber !== '') {
            $query->where('order_number', $orderNumber);
        }

        $orders = $query->limit(5)->get();
        $gateway = $this->smsGateway->heartbeatInfo();
        $activeDevices = Device::query()->where('user_id', $user->id)->count();
        $maxDevices = (int) ($this->admin->currentSettings()['drm_max_active_devices'] ?? Device::MAX_ACTIVE_DEVICES);

        $diagnostics = [];
        foreach ($orders as $order) {
            $latestPayment = $order->payments->first();
            $smsLog = ($latestPayment && ! empty($latestPayment->trx_id))
                ? MfsSmsLog::query()->where('trx_id', strtoupper($latestPayment->trx_id))->first()
                : null;

            $diagnosis = match (true) {
                $order->status === 'paid' && $activeDevices >= $maxDevices => 'PAID_BUT_DEVICE_LIMIT_REACHED',
                $order->status === 'paid' => 'ACTIVE_AND_PAID',
                $latestPayment === null => 'WAITING_FOR_TRX_ID',
                $latestPayment->status === 'rejected' => 'PAYMENT_REJECTED',
                $latestPayment->duplicate_trx_flagged => 'DUPLICATE_TRX_FLAGGED',
                $smsLog !== null && $smsLog->status === 'mismatch' => 'SMS_AMOUNT_OR_PROVIDER_MISMATCH',
                $latestPayment->amount_mismatch => 'AMOUNT_MISMATCH',
                $latestPayment->isPendingVerification() && $gateway['is_online'] => 'PENDING_SMS_OR_ADMIN_VERIFY',
                $latestPayment->isPendingVerification() => 'PENDING_MANUAL_ADMIN_VERIFY',
                default => strtoupper((string) $order->status),
            };

            if (in_array($diagnosis, ['DUPLICATE_TRX_FLAGGED', 'SMS_AMOUNT_OR_PROVIDER_MISMATCH', 'AMOUNT_MISMATCH'], true) && $latestPayment) {
                $this->telegram->notifyPaymentAlert(
                    $conversation,
                    'PAYMENT ISSUE / MISMATCH',
                    $order->order_number,
                    (string) $latestPayment->provider,
                    (string) $latestPayment->trx_id,
                    '৳'.number_format(((int) $latestPayment->amount_poisha) / 100, 0),
                    $diagnosis
                );
            }

            $diagnostics[] = [
                'order_number' => $order->order_number,
                'type' => $order->type,
                'status' => $order->status,
                'total_bdt' => '৳'.number_format(((int) $order->total_poisha) / 100, 0),
                'items' => $order->items->pluck('title_snapshot')->all(),
                'diagnosis' => $diagnosis,
                'latest_payment' => $latestPayment ? [
                    'provider' => $latestPayment->provider,
                    'trx_id' => $latestPayment->trx_id,
                    'status' => $latestPayment->status,
                    'amount_bdt' => '৳'.number_format(((int) $latestPayment->amount_poisha) / 100, 0),
                    'rejection_reason' => $latestPayment->rejection_reason,
                ] : null,
                'sms_log_status' => $smsLog?->status,
                'fix_trx_url' => $this->siteUrl()."/orders/{$order->id}",
            ];
        }

        return [
            'ok' => true,
            'sms_gateway_online' => (bool) $gateway['is_online'],
            'account_verified' => ($user->phone_verified_at !== null || $user->email_verified_at !== null),
            'active_devices' => "{$activeDevices}/{$maxDevices}",
            'orders' => $diagnostics,
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function createOrderInChat(array $args, BotConversation $conversation, array &$visualActions): array
    {
        $user = $conversation->linkedUser();
        if ($user === null) {
            return ['ok' => false, 'error' => 'AUTH_REQUIRED: Please verify your LearnVow account with OTP first.'];
        }

        $type = strtolower(trim((string) ($args['order_type'] ?? '')));
        $settings = $this->admin->currentSettings();

        if ($type === 'free_trial') {
            $sub = $this->billing->startFreeTrial($user);

            return [
                'ok' => true,
                'status' => 'trial_started',
                'ends_at' => $sub->ends_at?->toDateTimeString(),
                'library_url' => $this->siteUrl().'/en/books?filter=subscription',
            ];
        }

        if ($type === 'subscription') {
            $order = $this->billing->createSubscriptionOrder($user, null, 'manual');
        } elseif ($type === 'book') {
            $slug = trim((string) ($args['book_slug'] ?? ''));
            $coupon = isset($args['coupon_code']) ? trim((string) $args['coupon_code']) : null;
            $book = Book::query()->published()->where('slug', $slug)->first();
            if ($book === null) {
                return ['ok' => false, 'error' => 'Book not found. Call search_books first to get the exact slug.'];
            }
            $order = $this->billing->createBookOrder($user, $book, 'manual', $coupon !== '' ? $coupon : null);
        } else {
            return ['ok' => false, 'error' => 'Invalid order_type. Use book, subscription, or free_trial.'];
        }

        $visualActions['action_buttons'] = [
            ['type' => 'postback', 'title' => 'bKash TrxID দিন', 'payload' => "Order {$order->order_number} এর জন্য bKash এ পে করেছি, TrxID পাঠাচ্ছি"],
            ['type' => 'postback', 'title' => 'Nagad TrxID দিন', 'payload' => "Order {$order->order_number} এর জন্য Nagad এ পে করেছি, TrxID পাঠাচ্ছি"],
            ['type' => 'web_url', 'title' => 'অর্ডার পেজ', 'url' => $this->siteUrl()."/orders/{$order->id}"],
        ];

        return [
            'ok' => true,
            'order_number' => $order->order_number,
            'total_bdt' => '৳'.number_format(((int) $order->total_poisha) / 100, 0),
            'total_poisha' => (int) $order->total_poisha,
            'bkash_number' => (string) $settings['bkash_number'],
            'nagad_number' => (string) $settings['nagad_number'],
            'instructions' => 'Send the exact amount via bKash or Nagad Send Money, then reply with provider (bkash/nagad) and TrxID.',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function submitOrFixPaymentTrx(array $args, BotConversation $conversation): array
    {
        $user = $conversation->linkedUser();
        if ($user === null) {
            return ['ok' => false, 'error' => 'AUTH_REQUIRED: Please verify your LearnVow account with OTP first.'];
        }

        $orderNumber = trim((string) ($args['order_number'] ?? ''));
        $provider = strtolower(trim((string) ($args['provider'] ?? '')));
        $trxId = strtoupper(trim((string) ($args['trx_id'] ?? '')));
        $senderNumber = isset($args['sender_number']) ? trim((string) $args['sender_number']) : null;

        if (! in_array($provider, ['bkash', 'nagad'], true)) {
            return ['ok' => false, 'error' => 'Provider must be bkash or nagad.'];
        }
        if ($trxId === '' || strlen($trxId) < 5) {
            return ['ok' => false, 'error' => 'Please provide a valid TrxID.'];
        }

        $order = Order::query()
            ->where('user_id', $user->id)
            ->where('order_number', $orderNumber)
            ->first();

        if ($order === null) {
            return ['ok' => false, 'error' => 'Order not found on your linked LearnVow account.'];
        }

        if ($order->status === 'paid') {
            return ['ok' => true, 'status' => 'already_paid', 'order_number' => $order->order_number];
        }

        $hasPriorPayment = $order->payments()->where('method', 'manual')->exists();
        if ($hasPriorPayment && $order->status === 'payment_submitted') {
            $payment = $this->billing->replaceManualPaymentTrx($order, $user, $provider, $trxId, (int) $order->total_poisha, $senderNumber ?: null);
        } else {
            $payment = $this->billing->submitManualPayment($order, $user, $provider, $trxId, (int) $order->total_poisha, $senderNumber ?: null);
        }

        $order->refresh();
        $amountBdt = '৳'.number_format(((int) $order->total_poisha) / 100, 0);

        if ($payment->status === 'verified') {
            $this->telegram->notifySaleOrSignup(
                '🎉',
                'AUTO-VERIFIED SALE VIA BOT',
                "Customer: {$user->name}\nOrder: {$order->order_number}\nAmount: {$amountBdt} (".strtoupper($provider).")\nTrxID: {$trxId}"
            );
            \App\Jobs\SendMetaCapiEventJob::dispatchAfterResponse('Purchase', $user->id, 'order_paid_'.$order->order_number, [
                'currency' => 'BDT',
                'value' => round(((int) $order->total_poisha) / 100, 2),
                'order_id' => $order->order_number,
            ]);
        } else {
            $this->telegram->notifyPaymentAlert(
                $conversation,
                'NEW MANUAL TRXID SUBMITTED',
                $order->order_number,
                $provider,
                $trxId,
                $amountBdt,
                'Awaiting Admin / SMS verification'
            );
        }

        return [
            'ok' => true,
            'order_number' => $order->order_number,
            'order_status' => $order->status,
            'payment_status' => $payment->status,
            'auto_verified' => $payment->status === 'verified',
            'trx_id' => $payment->trx_id,
            'provider' => $payment->provider,
            'message' => $payment->status === 'verified'
                ? 'Payment auto-verified via SMS Gateway! Your order is now ACTIVE.'
                : 'TrxID submitted successfully. It is now awaiting SMS match or Admin verification.',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function handoffToHuman(array $args, BotConversation $conversation, array &$visualActions = []): array
    {
        $reason = mb_substr(trim((string) ($args['reason'] ?? 'Customer requested human support')), 0, 240);
        $summary = mb_substr(trim((string) ($args['summary'] ?? '')), 0, 2000);
        if (($summary === '' || $summary === '[Customer sent a voice message]') && ! empty($visualActions['captured_voice_quote'])) {
            $summary = mb_substr((string) $visualActions['captured_voice_quote'], 0, 2000);
        }

        $linkedUser = $conversation->linkedUser();
        $onlineNow = $this->guardrails->isSupportOnlineNow();

        $conversation->forceFill([
            'mode' => BotConversation::MODE_HUMAN_HANDOFF,
            'handoff_reason' => $reason,
            'handoff_at' => now(),
        ])->save();

        // IMPORTANT: Defer pass_thread_control until AFTER BotOrchestratorService delivers the reply!
        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $visualActions['pass_thread_control'] = $reason;
        }
        $visualActions['handoff_triggered'] = true;
        $visualActions['forward_voice_to_telegram'] = true;
        if (empty($visualActions['action_buttons'])) {
            $visualActions['action_buttons'] = [
                ['type' => 'postback', 'title' => 'বট আবার চালু করুন', 'payload' => 'RESUME_BOT'],
            ];
        }

        $ticketNumber = null;
        if (Schema::hasTable('support_tickets')) {
            $ticket = SupportTicket::query()->create([
                'user_id' => $linkedUser?->id,
                'requester_name' => $linkedUser?->name ?: ($conversation->customer_name ?: 'Chat Customer'),
                'requester_email' => $linkedUser?->email ?: ($linkedUser?->phone ?: "{$conversation->channel}:{$conversation->external_user_id}"),
                'subject' => '['.ucfirst($conversation->channel).' Handoff] '.$reason,
                'status' => 'escalated',
                'last_replied_by' => $linkedUser?->id,
                'last_replied_at' => now(),
            ]);

            SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'sender_id' => $linkedUser?->id,
                'sender_role' => $linkedUser ? 'reader' : 'guest',
                'body' => "Channel: {$conversation->channel}\nConversation ID: #{$conversation->id}\nExternal ID: {$conversation->external_user_id}\nOnline Now: ".($onlineNow ? 'Yes' : 'No (After-Hours)')."\nReason: {$reason}\n\nSummary:\n{$summary}",
                'is_internal' => false,
            ]);

            $ticketNumber = $ticket->ticket_number;
        }

        $this->telegram->notifyHumanHandoff($conversation, $reason, $summary, $ticketNumber, $onlineNow);

        return [
            'ok' => true,
            'handed_off' => true,
            'online_now' => $onlineNow,
            'ticket_number' => $ticketNumber,
            'support_contact' => $this->getSupportContactInfo(),
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function attachActionButtons(array $args, array &$visualActions): array
    {
        $preset = strtolower(trim((string) ($args['preset'] ?? '')));
        $baseUrl = $this->siteUrl();

        $buttons = match ($preset) {
            'auth_prompt' => [
                ['type' => 'postback', 'title' => 'নতুন অ্যাকাউন্ট খুলুন', 'payload' => 'আমি নতুন অ্যাকাউন্ট খুলতে চাই'],
                ['type' => 'postback', 'title' => 'আগের অ্যাকাউন্ট লিংক', 'payload' => 'আমার আগের অ্যাকাউন্ট লিংক করতে চাই'],
                ['type' => 'web_url', 'title' => 'সাইটে লগইন', 'url' => "{$baseUrl}/en/login"],
            ],
            'premium_offer' => [
                ['type' => 'postback', 'title' => '৭ দিন ফ্রি ট্রায়াল', 'payload' => 'আমি ৭ দিনের ফ্রি ট্রায়াল শুরু করতে চাই'],
                ['type' => 'postback', 'title' => '৳৯৯ সাবস্ক্রাইব', 'payload' => 'আমি LearnVow Premium সাবস্ক্রাইব করতে চাই'],
                ['type' => 'web_url', 'title' => 'প্রিমিয়াম বই দেখুন', 'url' => "{$baseUrl}/en/books?filter=subscription"],
            ],
            'become_author' => [
                ['type' => 'web_url', 'title' => 'লেখক হিসেবে আবেদন', 'url' => "{$baseUrl}/become-author"],
                ['type' => 'web_url', 'title' => '৮০% রয়্যালটি নিয়ম', 'url' => "{$baseUrl}/en/royalty-policy"],
            ],
            'support_help' => [
                ['type' => 'postback', 'title' => 'মানুষের সাথে কথা বলুন', 'payload' => 'মানুষের সাথে কথা বলতে চাই'],
                ['type' => 'web_url', 'title' => 'সাপোর্ট পেজ', 'url' => "{$baseUrl}/support"],
            ],
            default => [],
        };

        if ($buttons === []) {
            return ['ok' => false, 'error' => 'Unknown button preset.'];
        }

        $visualActions['action_buttons'] = $buttons;

        return ['ok' => true, 'attached_preset' => $preset];
    }

    /**
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $visualActions
     * @return array<string, mixed>
     */
    private function flagOffTopicOrEnd(array $args, BotConversation $conversation, array &$visualActions = []): array
    {
        $eventType = strtolower(trim((string) ($args['event_type'] ?? '')));
        $severity = strtolower(trim((string) ($args['severity'] ?? 'off_topic')));
        $reason = mb_substr(trim((string) ($args['reason'] ?? 'off_topic')), 0, 160);
        $quote = mb_substr(trim((string) ($args['customer_quote'] ?? '')), 0, 450);

        if ($eventType === 'conversation_end') {
            $this->guardrails->markSessionClosed($conversation);

            return ['ok' => true, 'session_closed' => true];
        }

        // Fall back to latest actual customer message text if Gemini omitted customer_quote
        if ($quote === '') {
            $quote = mb_substr(trim((string) ($conversation->messages()->where('direction', 'in')->latest('id')->value('body') ?? $reason)), 0, 450);
        }

        if ($quote !== '' && $quote !== '[Customer sent a voice message]') {
            $visualActions['captured_voice_quote'] = $quote;
        }

        // Server-side guard: NEVER fire an off-topic strike when a voice/text customer asked for a human!
        if ($this->guardrails->detectExplicitHumanHandoff($quote)) {
            return $this->handoffToHuman([
                'reason' => 'Customer requested human support',
                'summary' => $quote,
            ], $conversation, $visualActions);
        }

        $cooledDown = $this->guardrails->recordStrike($conversation, $reason ?: 'off_topic');
        $strikes = $this->guardrails->getStrikeCount($conversation);
        $alertFirst = (bool) config('bot.limits.alert_on_first_strike', true);
        $ruleLabel = $severity !== 'off_topic' ? $severity : ($reason ?: 'off_topic');

        if ($alertFirst || $cooledDown || $strikes >= 2 || in_array($severity, ['suspicious_manipulation', 'abusive'], true)) {
            $this->telegram->notifySecurityAlert($conversation, $ruleLabel, $quote, $strikes, $cooledDown);
            $visualActions['forward_voice_to_telegram'] = true;
            $visualActions['voice_alert_caption'] = "🛡️ Voice clip from Conv #{$conversation->id} ({$ruleLabel})";
        }

        return ['ok' => true, 'strikes' => $strikes, 'cooldown_triggered' => $cooledDown];
    }

    private function applyCatalogFilter($query, string $filter): void
    {
        if ($filter === 'free') {
            $query->where('is_free', true);
        } elseif ($filter === 'paid') {
            $query->where('is_free', false);
        } elseif ($filter === 'subscription') {
            $query->where('is_subscription_included', true);
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Book>  $books
     * @return list<array<string, mixed>>
     */
    private function formatBooks($books): array
    {
        $baseUrl = $this->siteUrl();

        return $books->map(function (Book $b) use ($baseUrl): array {
            $covers = $b->coverUrls();

            return [
                'title' => $b->title,
                'title_en' => $b->title_en,
                'slug' => $b->slug,
                'author' => $b->author?->pen_name,
                'category' => $b->category?->name_en ?: $b->category?->name,
                'is_free' => (bool) $b->is_free,
                'price_bdt' => $b->is_free ? 'Free' : '৳'.number_format(((int) $b->price_bdt) / 100, 0),
                'subscription_included' => (bool) $b->is_subscription_included,
                'cover_url' => $covers['card'] ?? $covers['detail'] ?? $covers['thumb'] ?? null,
                'url' => "{$baseUrl}/bn/books/{$b->slug}",
                'sample_reader_url' => "{$baseUrl}/reader/{$b->slug}",
            ];
        })->values()->all();
    }

    private function bindUserLink(BotConversation $conversation, User $user, string $verifiedVia): void
    {
        BotUserLink::query()->updateOrCreate(
            ['channel' => $conversation->channel, 'external_user_id' => $conversation->external_user_id],
            ['user_id' => $user->id, 'verified_via' => $verifiedVia, 'verified_at' => now()]
        );

        $conversation->forceFill([
            'user_id' => $user->id,
            'customer_name' => $conversation->customer_name ?: $user->name,
        ])->save();
    }

    private function consumePhoneOtpOrFail(string $phone, string $code): void
    {
        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', 'auth')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->isExpired()) {
            throw new \RuntimeException('OTP expired. Please request a new OTP.');
        }
        if ($otp->hasExceededAttempts()) {
            throw new \RuntimeException('Too many wrong OTP attempts. Please request a new OTP.');
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            throw new \RuntimeException('Invalid OTP code. Please check and try again.');
        }

        $otp->update(['consumed_at' => now()]);
    }

    private function sendEmailOtp(User $user, string $code): void
    {
        try {
            $user->notify(new \App\Notifications\WelcomeAndVerifyEmailNotification($code, 15));
        } catch (Throwable $e) {
            Log::warning('Bot email OTP send failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }
    }

    private function emailOtpKey(BotConversation $conversation, string $email): string
    {
        return 'bot:email-otp:'.md5($conversation->channel.'|'.$conversation->external_user_id.'|'.$email);
    }

    private function siteUrl(): string
    {
        $baseUrl = rtrim((string) config('app.url', 'https://vynixcore.top'), '/');

        return (str_contains($baseUrl, '127.0.0.1') || str_contains($baseUrl, 'localhost'))
            ? 'https://vynixcore.top'
            : $baseUrl;
    }

    private function settingOrConfig(string $settingKey, string $configKey): string
    {
        if (Schema::hasTable('platform_settings')) {
            $val = PlatformSetting::query()->where('key', $settingKey)->value('value');
            if ($val !== null && trim((string) $val) !== '') {
                return trim((string) $val);
            }
        }

        return (string) config($configKey, '');
    }
}
