# LearnVow Web — Master Screen Map (`screen-map.md`)

> **Design Direction:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)  
> **Ownership Rule:** Every screen (`LV-001`–`LV-114`, `114` total) is assigned to **exactly one** role file — shared screens go to the **lowest role** that uses them (`01-guest` < `02-reader` < `03-author` < `05-support` / `06-print-partner` / `04-admin` < `07-super-admin`).  
> **Codebase Audit Additions (`LV-093`–`LV-114`):** `22` missing/split screens discovered directly from `laravel/routes/web.php`, `laravel/resources/views/`, and `laravel/app/Filament/` (including branded 404/403 pages, separate Forgot vs Reset Password, Email/Phone verification gates, separate Blog/Legal/Clubs/Quiz/Pool/Tax-KYC/Print-Copies views, separate Admin CRUD resources, Staff 2FA profile, Print Partner login, Maintenance Mode, and Abuse Report form).

## Summary by Role

| Role File | Stitch Project | Screens | Parts | Part 1 / Rapid Flow Screens |
|---|---|---:|---:|---|
| `prompts/01-guest.md` | `LearnVow Web 01 Guest` | `30` | `6` | `LV-001`, `LV-002`, `LV-003`, `LV-004`, `LV-016` |
| `prompts/02-reader.md` | `LearnVow Web 02 Reader` | `30` | `6` | `LV-021`, `LV-030`, `LV-031`, `LV-032`, `LV-034` |
| `prompts/03-author.md` | `LearnVow Web 03 Author` | `13` | `3` | `LV-052`, `LV-053`, `LV-054`, `LV-058`, `LV-059` |
| `prompts/04-admin.md` | `LearnVow Web 04 Admin` | `15` | `3` | `LV-063`, `LV-064`, `LV-065`, `LV-066`, `LV-067` |
| `prompts/05-support.md` | `LearnVow Web 05 Support` | `8` | `2` | `LV-072`, `LV-073`, `LV-074`, `LV-075`, `LV-076` |
| `prompts/06-print-partner.md` | `LearnVow Web 06 Print Partner` | `5` | `1` | `LV-113`, `LV-077`, `LV-078`, `LV-079`, `LV-080` |
| `prompts/07-super-admin.md` | `LearnVow Web 07 Super Admin` | `13` | `3` | `LV-081`, `LV-082`, `LV-083`, `LV-085`, `LV-088` |
| **Total** | **7 Stitch Projects** | **`114`** | **`24`** | **35 core Rapid flow screens** |

---

## Complete Screen-to-Code Mapping (`LV-001` – `LV-114`)

| Screen ID | Screen Name | Role File | Part | Stitch Project | Route | Blade View or "New" |
|---|---|---|---:|---|---|---|
| `LV-001` | Home | `prompts/01-guest.md` | 1 | `LearnVow Web 01 Guest` | `/` (`/{locale}/`) | `catalog/home.blade.php` |
| `LV-002` | Book Detail | `prompts/01-guest.md` | 1 | `LearnVow Web 01 Guest` | `/books/{slug}` | `catalog/book-detail.blade.php` |
| `LV-003` | EPUB Reader — Main View | `prompts/01-guest.md` | 1 | `LearnVow Web 01 Guest` | `/reader/{slug}` | `reader/show.blade.php` |
| `LV-004` | Login | `prompts/01-guest.md` | 1 | `LearnVow Web 01 Guest` | `/login` | `auth/login.blade.php` |
| `LV-016` | Catalog / Browse & Filters | `prompts/01-guest.md` | 1 | `LearnVow Web 01 Guest` | `/books` | `catalog/browse.blade.php` |
| `LV-005` | Reader — TOC & In-Book Search | `prompts/01-guest.md` | 2 | `LearnVow Web 01 Guest` | `/reader/{slug}#toc` | `reader/show.blade.php` |
| `LV-006` | Reader — Typography & Display Settings | `prompts/01-guest.md` | 2 | `LearnVow Web 01 Guest` | `/reader/{slug}#settings` | `reader/show.blade.php` |
| `LV-007` | Reader — Bengali/English Dictionary Popup | `prompts/01-guest.md` | 2 | `LearnVow Web 01 Guest` | `/reader/{slug}#dictionary` | `reader/show.blade.php` |
| `LV-010` | PDF Fixed-Layout Reader | `prompts/01-guest.md` | 2 | `LearnVow Web 01 Guest` | `/reader/{slug}` (PDF mode) | `reader/show.blade.php` |
| `LV-029` | Audiobook Player | `prompts/01-guest.md` | 2 | `LearnVow Web 01 Guest` | `/audiobook/{slug}` | `reader/audiobook.blade.php` |
| `LV-017` | Search (Bangla, English & Transliteration) | `prompts/01-guest.md` | 3 | `LearnVow Web 01 Guest` | `/search` | `catalog/browse.blade.php` |
| `LV-018` | Categories & Category Detail | `prompts/01-guest.md` | 3 | `LearnVow Web 01 Guest` | `/categories/{slug}` | `catalog/browse.blade.php` |
| `LV-019` | Book Series Detail | `prompts/01-guest.md` | 3 | `LearnVow Web 01 Guest` | `/series/{slug}` | `catalog/series.blade.php` |
| `LV-020` | Author Public Profile | `prompts/01-guest.md` | 3 | `LearnVow Web 01 Guest` | `/authors/{slug}` | `catalog/author.blade.php` |
| `LV-028` | Shareable Quote Card Public Page | `prompts/01-guest.md` | 3 | `LearnVow Web 01 Guest` | `/quotes/{token}` | `engagement/quote-card.blade.php` |
| `LV-011` | Register Account | `prompts/01-guest.md` | 4 | `LearnVow Web 01 Guest` | `/login#register` (`POST /register`) | `auth/login.blade.php` |
| `LV-012` | Phone OTP Verification | `prompts/01-guest.md` | 4 | `LearnVow Web 01 Guest` | `/login#otp` (`POST /login/otp/verify`) | `auth/login.blade.php` |
| `LV-013` | Google Sign-In & Account Linking | `prompts/01-guest.md` | 4 | `LearnVow Web 01 Guest` | `/auth/google/redirect` | `New` |
| `LV-014` | Forgot Password | `prompts/01-guest.md` | 4 | `LearnVow Web 01 Guest` | `/forgot-password` | `auth/forgot-password.blade.php` |
| `LV-093` | Reset Password | `prompts/01-guest.md` | 4 | `LearnVow Web 01 Guest` | `/reset-password/{token}` | `auth/reset-password.blade.php` |
| `LV-015` | Onboarding (Language, Interests & Passkey) | `prompts/01-guest.md` | 5 | `LearnVow Web 01 Guest` | `/onboarding` | `New` |
| `LV-027` | Reading Circles (Book Clubs) Directory | `prompts/01-guest.md` | 5 | `LearnVow Web 01 Guest` | `/clubs` | `clubs/index.blade.php` |
| `LV-094` | Reading Circle Room & Discussion | `prompts/01-guest.md` | 5 | `LearnVow Web 01 Guest` | `/clubs/{slug}` | `clubs/show.blade.php` |
| `LV-048` | Help Center & Searchable FAQs | `prompts/01-guest.md` | 5 | `LearnVow Web 01 Guest` | `/help` | `legal/faq.blade.php` |
| `LV-049` | Book Copyright & License Page | `prompts/01-guest.md` | 5 | `LearnVow Web 01 Guest` | `/books/{slug}/license` | `catalog/book-license.blade.php` |
| `LV-050` | Legal Policies, Royalty & Publishing Guide | `prompts/01-guest.md` | 6 | `LearnVow Web 01 Guest` | `/legal/{slug}`, `/royalty-policy`, `/publishing-guide` | `legal/show.blade.php` |
| `LV-095` | Blog Index | `prompts/01-guest.md` | 6 | `LearnVow Web 01 Guest` | `/blog` | `blog/index.blade.php` |
| `LV-096` | Blog Article Detail | `prompts/01-guest.md` | 6 | `LearnVow Web 01 Guest` | `/blog/{slug}` | `blog/show.blade.php` |
| `LV-097` | Branded 404 Not Found Page | `prompts/01-guest.md` | 6 | `LearnVow Web 01 Guest` | `/*` (404) | `errors/404.blade.php` |
| `LV-098` | Branded 403 Access Denied Page | `prompts/01-guest.md` | 6 | `LearnVow Web 01 Guest` | `/*` (403) | `errors/403.blade.php` |
| `LV-021` | My Library | `prompts/02-reader.md` | 1 | `LearnVow Web 02 Reader` | `/my-library` (`/library`) | `reader/library.blade.php` |
| `LV-030` | LearnVow Premium & 7-Day Free Trial | `prompts/02-reader.md` | 1 | `LearnVow Web 02 Reader` | `/subscription` | `billing/subscription.blade.php` |
| `LV-031` | Per-Book Checkout | `prompts/02-reader.md` | 1 | `LearnVow Web 02 Reader` | `/checkout/books/{slug}` | `billing/checkout.blade.php` |
| `LV-032` | Manual bKash / Nagad TrxID Submission | `prompts/02-reader.md` | 1 | `LearnVow Web 02 Reader` | `/checkout/books/{slug}#trx` | `billing/checkout.blade.php` |
| `LV-034` | Account Balance & Top-Up | `prompts/02-reader.md` | 1 | `LearnVow Web 02 Reader` | `/wallet` | `billing/wallet.blade.php` |
| `LV-008` | Reader — Highlight, Note & Bookmark Sheet | `prompts/02-reader.md` | 2 | `LearnVow Web 02 Reader` | `/reader/{slug}#highlight` | `reader/show.blade.php` |
| `LV-009` | Reader — Book Notebook | `prompts/02-reader.md` | 2 | `LearnVow Web 02 Reader` | `/reader/{slug}/notebook` | `reader/notebook.blade.php` |
| `LV-022` | Offline Library & Downloads Manager | `prompts/02-reader.md` | 2 | `LearnVow Web 02 Reader` | `/offline-library` | `reader/offline-library.blade.php` |
| `LV-023` | Wishlist | `prompts/02-reader.md` | 2 | `LearnVow Web 02 Reader` | `/wishlist` | `engagement/wishlist.blade.php` |
| `LV-024` | Collections & Custom Shelves | `prompts/02-reader.md` | 2 | `LearnVow Web 02 Reader` | `/collections` | `engagement/collections.blade.php` |
| `LV-025` | Reading Stats, Goals & Streaks | `prompts/02-reader.md` | 3 | `LearnVow Web 02 Reader` | `/reading-stats` | `engagement/reading-stats.blade.php` |
| `LV-026` | My Vocabulary List | `prompts/02-reader.md` | 3 | `LearnVow Web 02 Reader` | `/vocabulary` | `engagement/vocabulary.blade.php` |
| `LV-099` | Vocabulary Flashcard Quiz | `prompts/02-reader.md` | 3 | `LearnVow Web 02 Reader` | `/vocabulary/quiz` | `engagement/vocabulary-quiz.blade.php` |
| `LV-037` | Order History | `prompts/02-reader.md` | 3 | `LearnVow Web 02 Reader` | `/orders` | `billing/orders.blade.php` |
| `LV-033` | Order Detail, Fix TrxID & PDF Invoice | `prompts/02-reader.md` | 3 | `LearnVow Web 02 Reader` | `/orders/{order}` | `billing/order-show.blade.php` |
| `LV-035` | Gift a Book & Redeem Gift Code | `prompts/02-reader.md` | 4 | `LearnVow Web 02 Reader` | `/gifts/redeem` | `billing/gift-redeem.blade.php` |
| `LV-036` | Coupons & Promo Code Sheet | `prompts/02-reader.md` | 4 | `LearnVow Web 02 Reader` | `/checkout/books/{slug}#coupon` | `billing/checkout.blade.php` |
| `LV-041` | Print-on-Demand (BD POD) Checkout | `prompts/02-reader.md` | 4 | `LearnVow Web 02 Reader` | `/books/{slug}/print` | `print/checkout.blade.php` |
| `LV-042` | Licensed Watermarked Print-Ready PDF | `prompts/02-reader.md` | 4 | `LearnVow Web 02 Reader` | `/books/{slug}/print#pdf` | `print/checkout.blade.php` |
| `LV-043` | Print Order Tracking | `prompts/02-reader.md` | 4 | `LearnVow Web 02 Reader` | `/print-orders` | `print/orders.blade.php` |
| `LV-044` | Support Tickets & New Ticket | `prompts/02-reader.md` | 5 | `LearnVow Web 02 Reader` | `/support` | `support/index.blade.php` |
| `LV-045` | Support Ticket Thread | `prompts/02-reader.md` | 5 | `LearnVow Web 02 Reader` | `/support#thread` | `support/index.blade.php` |
| `LV-046` | Notifications Inbox & Preferences | `prompts/02-reader.md` | 5 | `LearnVow Web 02 Reader` | `/notifications` | `engagement/notifications.blade.php` |
| `LV-047` | Refer & Earn | `prompts/02-reader.md` | 5 | `LearnVow Web 02 Reader` | `/referrals` | `engagement/referrals.blade.php` |
| `LV-100` | Email & Phone Purchase Verification Gates | `prompts/02-reader.md` | 5 | `LearnVow Web 02 Reader` | `/email/verify`, `/phone/verify` | `auth/verify-email.blade.php`, `auth/verify-phone.blade.php` |
| `LV-038` | Account Profile & Preferences | `prompts/02-reader.md` | 6 | `LearnVow Web 02 Reader` | `/account/profile` | `account/profile.blade.php` |
| `LV-039` | Account Deletion & Data Privacy | `prompts/02-reader.md` | 6 | `LearnVow Web 02 Reader` | `/account/profile#delete` | `account/profile.blade.php` |
| `LV-040` | Active Devices (3-Device Limit) | `prompts/02-reader.md` | 6 | `LearnVow Web 02 Reader` | `/account/devices` | `account/devices.blade.php` |
| `LV-101` | Abuse & Copyright Takedown Report Form | `prompts/02-reader.md` | 6 | `LearnVow Web 02 Reader` | `/reports/create` | `New` |
| `LV-051` | Become an Author (Application & Pending) | `prompts/02-reader.md` | 6 | `LearnVow Web 02 Reader` | `/become-author` | `author/apply.blade.php` |
| `LV-052` | Author Studio Dashboard | `prompts/03-author.md` | 1 | `LearnVow Web 03 Author` | `/author/dashboard` | `author/dashboard.blade.php` |
| `LV-053` | Author — My Books List | `prompts/03-author.md` | 1 | `LearnVow Web 03 Author` | `/author/books` | `author/books.blade.php` |
| `LV-054` | Author — Create/Edit Book & Direct R2 Upload | `prompts/03-author.md` | 1 | `LearnVow Web 03 Author` | `/author/books/create`, `/author/books/{book}/edit` | `author/book-form.blade.php` |
| `LV-058` | Author — Per-Book Sales Earnings Ledger | `prompts/03-author.md` | 1 | `LearnVow Web 03 Author` | `/author/earnings` | `author/earnings.blade.php` |
| `LV-059` | Author — Payouts & Monthly Statements | `prompts/03-author.md` | 1 | `LearnVow Web 03 Author` | `/author/payouts` | `author/payouts.blade.php` |
| `LV-102` | Author — Subscription Reading-Time Pool | `prompts/03-author.md` | 2 | `LearnVow Web 03 Author` | `/author/pool` | `author/pool.blade.php` |
| `LV-056` | Author — Analytics | `prompts/03-author.md` | 2 | `LearnVow Web 03 Author` | `/author/analytics` | `author/analytics.blade.php` |
| `LV-055` | Author — Audio Chapters Manager | `prompts/03-author.md` | 2 | `LearnVow Web 03 Author` | `/author/audio` | `author/audio.blade.php` |
| `LV-057` | Author — Reader Reviews & Replies | `prompts/03-author.md` | 2 | `LearnVow Web 03 Author` | `/author/reviews` | `author/reviews.blade.php` |
| `LV-060` | Author — Promotions (Free Days & Discounts) | `prompts/03-author.md` | 2 | `LearnVow Web 03 Author` | `/author/promotions` | `author/promotions.blade.php` |
| `LV-061` | Author — Studio Settings & bKash Update | `prompts/03-author.md` | 3 | `LearnVow Web 03 Author` | `/author/settings` | `author/settings.blade.php` |
| `LV-062` | Author — Tax & KYC Verification | `prompts/03-author.md` | 3 | `LearnVow Web 03 Author` | `/author/tax-kyc` | `author/tax-kyc.blade.php` |
| `LV-103` | Author — Print Copies & BD POD Sales | `prompts/03-author.md` | 3 | `LearnVow Web 03 Author` | `/author/print-copies` | `author/print-copies.blade.php` |
| `LV-063` | Admin — Operations Dashboard | `prompts/04-admin.md` | 1 | `LearnVow Web 04 Admin` | `/admin` | `Filament: AdminOperationsStatsWidget` |
| `LV-064` | Admin — Manual Payment TrxID Queue | `prompts/04-admin.md` | 1 | `LearnVow Web 04 Admin` | `/admin/payments` | `Filament: PaymentResource` |
| `LV-065` | Admin — Book Review & Catalog Queue | `prompts/04-admin.md` | 1 | `LearnVow Web 04 Admin` | `/admin/books` | `Filament: BookResource` + `filament/modals/book-preview.blade.php` |
| `LV-066` | Admin — Author Applications & Detail | `prompts/04-admin.md` | 1 | `LearnVow Web 04 Admin` | `/admin/authors`, `/admin/authors/{id}` | `Filament: AuthorResource` |
| `LV-067` | Admin — Orders & 7-Day Refunds | `prompts/04-admin.md` | 1 | `LearnVow Web 04 Admin` | `/admin/orders` | `Filament: OrderResource` |
| `LV-104` | Admin — Account Balance Transactions Ledger | `prompts/04-admin.md` | 2 | `LearnVow Web 04 Admin` | `/admin/transactions` | `Filament: TransactionResource` |
| `LV-068` | Admin — Subscriptions Management | `prompts/04-admin.md` | 2 | `LearnVow Web 04 Admin` | `/admin/subscriptions` | `Filament: SubscriptionResource` |
| `LV-105` | Admin — Readers Directory (Read-Only) | `prompts/04-admin.md` | 2 | `LearnVow Web 04 Admin` | `/admin/readers` | `Filament: ReaderDirectoryResource` |
| `LV-069` | Admin — Print Orders Queue & Assignment | `prompts/04-admin.md` | 2 | `LearnVow Web 04 Admin` | `/admin/print-orders` | `Filament: PrintOrderResource` |
| `LV-071` | Admin — Author Payouts (Read-Only) | `prompts/04-admin.md` | 2 | `LearnVow Web 04 Admin` | `/admin/author-payouts` | `Filament: AuthorPayoutResource` |
| `LV-070` | Admin — Coupons Management | `prompts/04-admin.md` | 3 | `LearnVow Web 04 Admin` | `/admin/coupons` | `Filament: CouponResource` |
| `LV-106` | Admin — Categories Management | `prompts/04-admin.md` | 3 | `LearnVow Web 04 Admin` | `/admin/categories` | `Filament: CategoryResource` |
| `LV-107` | Admin — Homepage Banners Management | `prompts/04-admin.md` | 3 | `LearnVow Web 04 Admin` | `/admin/banners` | `Filament: BannerResource` |
| `LV-108` | Admin — CMS Pages Management | `prompts/04-admin.md` | 3 | `LearnVow Web 04 Admin` | `/admin/pages` | `Filament: PageResource` |
| `LV-109` | Admin — Author Promotions Moderation | `prompts/04-admin.md` | 3 | `LearnVow Web 04 Admin` | `/admin/author-promotions` | `Filament: AuthorPromotionResource` |
| `LV-072` | Support — Ticket Queue | `prompts/05-support.md` | 1 | `LearnVow Web 05 Support` | `/admin/support-tickets` | `Filament: SupportTicketResource` |
| `LV-073` | Support — Ticket Thread (Reply & Escalate) | `prompts/05-support.md` | 1 | `LearnVow Web 05 Support` | `/admin/support-tickets/{id}` | `Filament: ViewSupportTicket` + `filament/modals/support-thread.blade.php` |
| `LV-074` | Support — Escalations Queue | `prompts/05-support.md` | 1 | `LearnVow Web 05 Support` | `/admin/escalations` | `filament/pages/escalations.blade.php` |
| `LV-075` | Support — 48h SLA Content Reports Queue | `prompts/05-support.md` | 1 | `LearnVow Web 05 Support` | `/admin/reports` | `Filament: ReportResource` |
| `LV-076` | Support — Review Moderation | `prompts/05-support.md` | 1 | `LearnVow Web 05 Support` | `/admin/reviews` | `Filament: ReviewResource` |
| `LV-110` | Support — FAQs Manager | `prompts/05-support.md` | 2 | `LearnVow Web 05 Support` | `/admin/faqs` | `Filament: FaqResource` |
| `LV-111` | Support — SMS & Email Broadcast Campaigns | `prompts/05-support.md` | 2 | `LearnVow Web 05 Support` | `/admin/sms-broadcast` | `filament/pages/sms-broadcast.blade.php` |
| `LV-112` | Staff — Admin Login & Optional 2FA Profile | `prompts/05-support.md` | 2 | `LearnVow Web 05 Support` | `/admin/login`, `/admin/profile` | `Filament: AdminPanelProvider` |
| `LV-113` | Print Partner — Login & Auto-Redirect | `prompts/06-print-partner.md` | 1 | `LearnVow Web 06 Print Partner` | `/print-partner/login` | `Filament: PrintPartnerPanelProvider` |
| `LV-077` | Print Partner — Assigned Print Orders Queue | `prompts/06-print-partner.md` | 1 | `LearnVow Web 06 Print Partner` | `/print-partner/assigned-print-orders` | `Filament: AssignedPrintOrderResource` |
| `LV-078` | Print Partner — Order Detail & Pipeline | `prompts/06-print-partner.md` | 1 | `LearnVow Web 06 Print Partner` | `/print-partner/assigned-print-orders/{id}` | `Filament: AssignedPrintOrderResource` |
| `LV-079` | Print Partner — Completed Orders History | `prompts/06-print-partner.md` | 1 | `LearnVow Web 06 Print Partner` | `/print-partner/history` | `Filament: CompletedPrintOrderResource` |
| `LV-080` | Print Partner — Partner Profile | `prompts/06-print-partner.md` | 1 | `LearnVow Web 06 Print Partner` | `/print-partner/profile` | `filament/print-partner/profile.blade.php` |
| `LV-081` | Super Admin — Platform Settings & Pricing | `prompts/07-super-admin.md` | 1 | `LearnVow Web 07 Super Admin` | `/admin/settings` | `filament/pages/platform-settings.blade.php` |
| `LV-082` | Super Admin — Roles & Permissions | `prompts/07-super-admin.md` | 1 | `LearnVow Web 07 Super Admin` | `/admin/roles` | `Filament: RoleResource` |
| `LV-083` | Super Admin — Users & Staff Management | `prompts/07-super-admin.md` | 1 | `LearnVow Web 07 Super Admin` | `/admin/users` | `Filament: UserResource` |
| `LV-085` | Super Admin — Author Payout Approvals | `prompts/07-super-admin.md` | 1 | `LearnVow Web 07 Super Admin` | `/admin/author-payouts#approve` | `Filament: AuthorPayoutResource` |
| `LV-088` | Super Admin — Audit Logs Diff Viewer | `prompts/07-super-admin.md` | 1 | `LearnVow Web 07 Super Admin` | `/admin/audit-logs` | `Filament: AuditLogResource` |
| `LV-087` | Super Admin — Executive Analytics & Exports | `prompts/07-super-admin.md` | 2 | `LearnVow Web 07 Super Admin` | `/admin#analytics`, `/admin/exports/*` | `Filament: SuperAdminAnalyticsWidget` |
| `LV-086` | Super Admin — Subscription Pool & Distribution | `prompts/07-super-admin.md` | 2 | `LearnVow Web 07 Super Admin` | `/admin/pool` | `filament/pages/subscription-pool.blade.php` |
| `LV-084` | Super Admin — Global Device Revocation | `prompts/07-super-admin.md` | 2 | `LearnVow Web 07 Super Admin` | `/admin/devices` | `Filament: DeviceResource` |
| `LV-089` | Super Admin — Backups & Recovery | `prompts/07-super-admin.md` | 2 | `LearnVow Web 07 Super Admin` | `/admin/backups` | `filament/pages/backups.blade.php` |
| `LV-092` | Super Admin — SMS Gateway Monitor & Outbox | `prompts/07-super-admin.md` | 2 | `LearnVow Web 07 Super Admin` | `/admin/sms-gateway` | `filament/pages/sms-gateway.blade.php` |
| `LV-090` | Super Admin — Content Protection & DRM | `prompts/07-super-admin.md` | 3 | `LearnVow Web 07 Super Admin` | `/admin/protection` | `filament/pages/content-protection.blade.php` |
| `LV-114` | Super Admin — Maintenance Mode | `prompts/07-super-admin.md` | 3 | `LearnVow Web 07 Super Admin` | `/admin/maintenance` | `filament/pages/maintenance-mode.blade.php` |
| `LV-091` | Super Admin — AI, Crawler & GEO Policy | `prompts/07-super-admin.md` | 3 | `LearnVow Web 07 Super Admin` | `/admin/ai-features` | `filament/pages/ai-features.blade.php` |

> **Non-Screen Assets / Partials (Not Separate Screens):** `layouts/app.blade.php`, `components/book-card.blade.php`, `author/_nav.blade.php`, `sitemap.blade.php`, `emails/admin-broadcast.blade.php`, `billing/invoice-pdf.blade.php` (downloaded from `LV-033`), `print/watermarked-pdf.blade.php` (downloaded from `LV-042`), `author/payout-statement-pdf.blade.php` (downloaded from `LV-059`), and unused `welcome.blade.php`.
