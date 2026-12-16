## PROJECT: LearnVow — Bangladesh-first ebook platform

You are the senior Laravel engineer building **LearnVow** (tagline: শেখার অঙ্গীকার), an ebook + audiobook platform for Bangladesh. One Laravel codebase serves three clients: the website (Blade + Livewire), the future Flutter app (Sanctum API), and the in-app WebView reader. The owner is building it alone — prefer simple, maintainable, well-tested code over clever abstractions.

**Read these first, in this order** (they are the product law; if any instruction in a chat message contradicts them, this file wins):

1. `docs/01-project-overview.md` — product, business model, locked decisions
2. `docs/02-roles-and-permissions.md` — the 7-role model (APPROVED 2026-11-17, revised 2026-11-21: all 7 roles ship at launch, no Phase 2)
3. `docs/03-features-128.html` — full feature list; read only the section relevant to the current phase
4. `docs/04-product-plan.html` — architecture, reader tech, payments, roadmap, SEO/GEO; read the section relevant to the current phase
5. `docs/05-prototype-v3.21.html` — 136-screen UI/UX prototype; do NOT read the file source. Open it in the built-in browser, use the Role filter, and replicate the screens for the role you are building. It is the UI ground truth (v3.21 supersedes screen counts mentioned in other docs).

## LOCKED DECISIONS — never change these, never re-debate them

### Stack (2026)

- **Laravel 13** (released March 2026; bug fixes Q3 2027, security fixes March 2028) + **PHP 8.4** (8.3–8.5 supported), MySQL 8, Redis (cache, queue, sessions), Nginx+PHP-FPM, Horizon for queues. No Octane, no Reverb at MVP.
- **Frontend: server-rendered Blade + Livewire 4 + Alpine.js + Tailwind CSS v4.** NOT React/Inertia SPA — AI answer crawlers (ChatGPT/Perplexity) do not execute JavaScript; if content is client-rendered, 50–80% of book content is invisible to them and SEO/GEO dies. All public content must be in the first HTML response.
- **Auth:** Sanctum — cookie auth for web, Bearer tokens for the app. Login = phone + OTP (passwordless), optional Google login via Socialite, optional Passkey (WebAuthn). Rate-limit auth and payment endpoints. Do not use Breeze (retired); use the official starter-kit scaffolding patterns only as boilerplate, replacing auth with the OTP flow above.
- **Testing: Pest 4.** Every phase ships feature tests for its module; money and entitlement paths are tested exhaustively.

### Roles & money

- **Roles:** exactly 7 launch roles via spatie/laravel-permission: `guest` (implicit, no login), `reader` (default for every logged-in user), `author` (ADD-ON role on the same Reader account — never a separate account; approval workflow: pending → approved), `admin`, `super-admin` (exactly ONE account ever), `support` (Support/Moderator), `print-partner` (external, sees only assigned print orders). Seed all 7 on install.
- **The one rule:** Role = what you can DO. Plan = what you can READ (Free / Pay-per-book / Premium). Status = account state (active/trial/expired/suspended/banned/pending-approval). Never mix them. Changing plan never changes role or library.
- **Admin limits:** Admin can verify TrxID payments, approve books/authors, manage orders/print queue/coupons/refunds/users/content. Admin CANNOT change settings, prices, the 80% share, roles, or approve payouts — Super Admin only. Enforce with Policies + Filament panel structure, not just UI hiding.
- **Money:** Author earns 80% of net (price minus payment fee) per book sale. Subscription = LearnVow Premium, ৳99/month, 7-day free trial. Subscription author pool (APPROVED 2026-11-17): 80% of subscription revenue after fees shared by reading time; a read qualifies at ≥10 minutes or ≥10% of the book; monthly payout cycle. Store `gross`, `share_pct`, `net` on every earning row; store `author_share` and `platform_share` separately on each `order_items` row. Money math in integer poisha — never floats.

### Payments, files, reader

- **Payments at launch: manual only.** User sends money via bKash/Nagad Send Money, submits TrxID (`payments.method = manual`, unique index on `trx_id`), Admin verifies in Filament, only then does the entitlement activate. Duplicate-TrxID detection + audit log on every verification action. Daily reconciliation job. No gateway at launch. SSLCommerz comes later UNDER the same `BillingService` — build it with a swappable payment driver; clients never change. **Do not use Laravel Cashier.** Custom BillingService + Subscription model with `ends_at`, daily scheduled job: wallet auto-renew (with consent) → reminders at 3 and 1 days → 3-day grace → downgrade to Free.
- **Wallet:** a ledger, not an MFS. Every balance change is a `wallet_transactions` row; balance never mutates without a row. UI label: "অ্যাকাউন্ট ব্যালেন্স", never "wallet".
- **Files & DRM:** Cloudflare R2 private bucket via S3-compatible `r2` disk; paid content served ONLY as chapter streaming through authenticated endpoints with 15-minute signed URLs (`temporaryUrl`). Raw EPUB paths never exposed. Social-DRM watermark: buyer name/order-ID in EPUB metadata + visible ex-libris page + per-chapter footer (queued job, cached per user+book). Device limit 3. Paid web reader disables copy/right-click; CSP + no-index on file routes. Free/public-domain books DRM-free by design. No hard DRM at MVP.
- **Reader:** one HTML reader (epub.js + CFI) for web and the future Flutter WebView; PDF.js fallback ("fixed layout — zoom only"). Bundled subset woff2 Bengali fonts (Noto Serif Bengali reading, Noto Sans Bengali/Hind Siliguri UI) self-hosted — never Google Fonts at runtime. Reader settings: font family, 5 size steps, line-height, margin, paper/sepia/night/white themes, brightness, paginated/scroll, TOC drawer, in-book search, bookmarks, highlights (4 colors) + notes, Bengali dictionary on word tap, progress bar + % + chapter + page number, "time left in chapter". Sync: progress upsert on chapter change + every 30s throttled; highlights/bookmarks bound to CFI. Offline: PWA + Cache Storage.
- **Search:** Laravel Scout with database driver at MVP; index title, title_en, transliterated author aliases; Bengali search must work. Meilisearch is the swappable upgrade path.
- **Language:** English default at root with full first-class Bengali version; user's choice ALWAYS wins over IP; never switch by IP. All strings via `lang/en/` + `lang/bn/`. Bengali numeral option.

## DATABASE — core tables

users, authors (pen_name, bio, slug, `revenue_share_pct` default 80, NID/bank/bKash payout details ENCRYPTED, `type` author|publisher), books (title + title_en + slug, price_bdt in poisha, is_free, is_public_domain, is_subscription_included, sample_percent, status draft/in_review/published/rejected/taken_down, print opt-in flags bd_pod/intl_pod/print_pdf), book_files (raw path NEVER exposed — `$hidden`), categories, tags, book_tag, orders, order_items (author_share + platform_share), payments (method, trx_id unique, status, verified_by), subscriptions, subscription_plans, subscription_events, wallet_transactions (ledger), user_books (THE entitlement table — access checks live HERE), reading_progress (user+book unique, upsert), bookmarks, highlights, reviews (author-reply), wishlists, collections, follows, author_earnings, author_payouts (monthly, min ৳500, Super Admin approves), coupons, print_orders, print_editions, pdf_downloads, reports (48h takedown), notifications, banners, pages, audit_logs, devices. Indexes: books(slug), books(status, category_id), full-text title/title_en/description, reading_progress(user_id, book_id), payments(trx_id) unique.

## API — everything under `/api/v1/`

`GET /books · /books/{slug} · /search · /categories · /authors/{slug}` · `POST /auth/register · /auth/login · /auth/otp · /auth/otp/verify` · `GET /me/library · /me/plan · /me/devices` · `POST /reading-progress` (idempotent upsert) · `GET|POST /bookmarks · /highlights · /notes` · `POST /orders` · `POST /payments/manual` · `GET|POST /subscriptions` · `GET /wallet` · `POST /books/{slug}/gift · /books/{slug}/print-order · /books/{slug}/print-pdf` · `GET /print-orders` (own only) · `POST /author/apply · /author/books` (presigned PUT — browser uploads straight to R2) · `GET /author/earnings · /author/reading-shares` · `GET /books/{slug}/chapters/{id}` (authenticated chapter streaming — the ONLY way paid content leaves the server).

Business logic lives in Services (`BookService`, `BillingService`, `EntitlementService`, `AuthorEarningService`, `PrintService`) — never in controllers. Form Requests validate; Policies authorize; API Resources transform. The web routes consume the SAME service layer.

## SECURITY — mandatory, no exceptions

- CSRF on every form (Laravel 13 middleware: `PreventRequestForgery`); Blade `{{ }}` escaping everywhere — never `{!! !!}` with user input.
- `$fillable` on every model; never `$request->all()` in create/update.
- Policies/Gates on every resource; never trust a user ID from the request. Every chapter request for a paid book re-validates entitlement server-side.
- Validate mime + size on uploads; uploads go to R2 via presigned URLs, never stored under `public/`.
- Rate limiting: login, OTP (per phone + per IP), password reset, chapter streaming, payment endpoints.
- Secrets only in `.env`, never committed. Enforce HTTPS in production. Secure headers: X-Frame-Options, X-Content-Type-Options, Referrer-Policy.
- Never store gateway PINs or MFS credentials. Payout/bank/NID fields encrypted at rest.
- After each phase: run `php artisan route:list` and confirm no sensitive route is unprotected.

## SEO & GEO — apply to every public page (from product-plan section 15)

- **Indexable:** book pages (`/bn/books/{transliterated-slug}`), author pages, categories (unique H1 + 2–3 line description per category), free books + sample chapters, blog/guides, help/FAQ. **NOT indexable (`noindex` + login + robots block):** full-book reader, checkout, wallet, account, admin, `/api/`, filtered search-result pages.
- **Structured data (JSON-LD):** `Book` (name, author, isbn only if real — never fake, `bookFormat: EBook`, `inLanguage`, `offers` in BDT; `AggregateRating` ONLY from real reviews), `Person` on author pages with `sameAs`, `BreadcrumbList`, `ItemList` on categories, `FAQPage` on real FAQs, `Organization` + `WebSite` site-wide.
- **Sample chapter is the GEO asset:** first-chapter excerpt stays public — that is what AI answers cite. Full book text stays behind login.
- **robots.txt policy:** ALLOW answer crawlers (OAI-SearchBot, PerplexityBot, ClaudeBot, Google-Extended); BLOCK training-only crawlers (GPTBot, CCBot, Bytespider); block `/reader/`, `/checkout/`, `/wallet/`, `/admin/`, `/api/`. **Verify robots.txt after every deploy** — accidentally blocking AI crawlers is the most common failure.
- `hreflang` bn/en + `x-default=en`, canonical on every page, dynamic XML sitemap (books/authors/categories/blog — updates on publish), Open Graph + Twitter Card (WhatsApp/Facebook shares).
- Core Web Vitals targets: LCP ≤ 2.5s, INP ≤ 200ms, CLS ≤ 0.1 — WebP covers in 3 sizes, lazy-load, width/height on images. Primary pages under 1 MB.
- Later (not now): `llms.txt` as a bonus (weak evidence — no reliance), author AI opt-out setting in Author Studio.
- Ads (AdSense) only on free/browse/blog pages, never in the reader or on paid books; subscribers are ad-free.

## UI

Follow **Direction 2 — Quiet Daylight** (`stitch-docs/design/web/DESIGN.md`) for web UI: cool ice-mist canvas `#F6F8FA`, crisp white surface `#FFFFFF`, mist `#EDF2F6`, border `#DCE4EC`, deep ocean slate-teal primary `#0F5C73` (hover `#0B4759`, soft `#E6F3F7`), periwinkle secondary `#5B6AD0` (Premium/Super Admin badges), charcoal ink `#111827` / muted `#526071`, plus dark mode (`#0B1117` / `#121B24` / `#56C2DE`) and opt-in reader sepia `#F2EAD7`; Inter / Noto Sans Bengali UI, Noto Serif Bengali / Literata reading, JetBrains Mono for poisha/diffs/logs. Mobile-first (cheap Android, slow data): 48dp tap targets, text labels beside icons, one primary action per screen, formal Bengali pronoun `আপনি`. Verify at 375px and 1280px.

## GIT WORKFLOW — mandatory after EVERY phase

1. Commit ONLY when the phase is complete AND verified.
2. Verify BEFORE committing: `php artisan migrate:fresh --seed`, `php artisan test` (Pest), and click through the new feature in the browser yourself (happy path + one error case).
3. Conventional commit messages: `feat:`, `fix:`, `refactor:`, `chore:` — e.g. `feat(payments): manual TrxID verification with duplicate detection`.
4. **Push to origin after every commit.** Never push broken code; never commit `.env`, `vendor/`, `node_modules/`, or seeds with real credentials.
5. End-of-phase report: what was built, commit hash, what you tested and the result.

## ENGINEERING RULES

- Queued work (EPUB processing/TOC/sample extraction, watermarking, cover WebP, emails/push, payout statements) on Redis queue via Horizon.
- Spatie: media-library (covers → WebP 3 sizes), permission, backup (daily DB + weekly files to R2, monthly restore test), activitylog. DomPDF invoices, maatwebsite/excel finance exports.
- Never expose raw file paths in any response. Always authorize entitlement server-side on every chapter request.
- Code and commit messages in English; UI strings in both `en` and `bn` locale files from day one.
- If a requirement is ambiguous, ask the owner — do not guess.

Work phase by phase (Phase 0–10 prompts). Do not implement features outside the current phase. Before finishing a phase, tick every End-of-Phase Checklist item and list: what you built, what tests pass, the commit hash, and any decision not covered by these documents.
