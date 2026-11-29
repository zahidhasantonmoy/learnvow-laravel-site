# LearnVow — Project Overview and Features List

> Tagline: **শেখার অঙ্গীকার** (Shekhar Angikar — a vow to learn)
> Brand: LearnVow | Website (to buy later): learnvow.com
> Last updated: 2026-11-11

## 1. Project overview

LearnVow is a Bangladesh-first ebook platform — website first, then Android and iOS apps.
Readers buy ebooks one by one, or take a subscription and read all paid books and audiobooks.
Authors publish their own books and earn a share. Some books are free, including public-domain
classics. Later the platform launches internationally, with Bangladeshi and foreign authors.

- **Market:** Bangladesh first (Bengali readers), then West Bengal and the Bengali diaspora.
- **Language:** English is the main/default site, with a full Bengali version. A user-chosen
  language always wins over IP. Language is never changed by IP.
- **Company:** Private Limited (private limited company).
- **Builder:** Built alone by the owner (Super Admin).

## 2. Final decisions (locked 2026-11-10 / 2026-11-11)

| Decision | Value |
|---|---|
| Author share | 80% of net (price minus payment fee) |
| Subscription | LearnVow Premium, ৳99/month, 7-day free trial |
| Subscription author pay | **Proposed only — NOT yet approved (asked 2026-11-11, no answer yet).** Proposed pool: 80% of subscription revenue after fees is shared by reading time. Example: ৳7,760 pool × 8.2% reading share = ৳636 |
| Per-book author pay | Direct 80% of net. Example: ৳150 book → ৳147 after fees → author ৳117.60 (the earlier ৳120 figure ignored the fee — corrected 2026-11-11) |
| First 100 books | Public-domain books + owner's own commissioned collection |
| Domain | learnvow.com — to be bought later |
| Payment at launch | Manual only — bKash/Nagad Send Money + TrxID submission, Admin verifies |
| Payment later | SSLCommerz / gateway (auto-renew, saved payments) |
| App | Flutter (one app for Android + iOS) |
| Backend | Laravel 13 API (one API for web, Android, iOS) |
| Audiobooks | Included |
| Print | (1) Local print-on-demand in Bangladesh, (2) watermarked licensed print-ready PDF download at a higher price for personal printing, (3) international print-on-demand via a partner later |
| Print partner | Local (Bangladesh) |
| Logo | To be made later |
| Tagline | শেখার অঙ্গীকার |

## 3. Business model — three income channels

1. **Per-book sales** — reader buys one book at a time.
2. **Subscription** — LearnVow Premium ৳99/month, 7-day free trial. Main income basis.
3. **Google AdSense** — only on free/browse pages, never inside the reader or on paid books.
   Subscribers are ad-free. Ads alone cannot carry the business.

Modelled medium-scale platform keep: about **৳64,500/month** (modelled, not guaranteed),
down from about ৳138,000/month at a 50% author share — the 80% share thins the margin,
so subscription volume is the main basis.

## 4. Roles — 5 system roles at launch

Core rule: **Role = what you can DO. Plan = what you can READ.**
Free vs Premium is a plan, not a role.

1. **Guest** (no login) — browse, search, read free samples, register.
2. **Reader** (default for every logged-in user) — read free books, buy books one by one,
   library, bookmarks, highlights, notes, reading progress, audiobooks, print orders.
   Plans inside Reader: Free / Pay-per-book / Premium (৳99/month).
3. **Author** (add-on role on the same Reader account, after Admin approval) — publish
   books/audiobooks, set price and print permission, see sales and 80% earnings,
   request payout via bKash (monthly, minimum ৳500).
4. **Admin** — approve books/authors, verify manual payments (TrxID), manage orders,
   print queue, subscriptions, users, content. Cannot change settings, prices,
   roles, or approve payouts.
5. **Super Admin / Owner** (the user, only one account) — everything Admin can do,
   plus settings, prices, roles, payout approval, full control. At launch the owner
   is also the Admin.

Later roles: **Support / Moderator** and **Print Partner** (sees only assigned print orders).

## 5. Tech stack

- Backend: Laravel 13, PHP 8.3–8.5, Sanctum API, Filament admin
- App: Flutter (Android + iOS, one codebase)
- Reader: EPUB-first (epub.js), PDF.js fallback, Noto Serif Bengali for reading,
  Hind Siliguri / Noto Sans Bengali for UI, bundled Bengali font in the app
  (Bengali rendering is a proven failure mode — never rely on the device font)
- Files: Cloudflare R2 behind short-lived signed URLs, chapter streaming,
  social-DRM watermarking (buyer watermark per file), encrypted offline cache —
  not raw EPUB download, not hard DRM
- Database: users, authors, books, book_files, categories, orders, payments,
  subscriptions, user_books (entitlements), reading_progress, bookmarks,
  highlights, reviews, wishlists, collections, follows, wallet_transactions,
  author_payouts, author_earnings, coupons, print_orders, print_editions,
  pdf_downloads, reports/takedowns, audit_logs

## 6. Features list — 82 features

Source: feature research 2026-11-11 (Kindle, Google Play Books, Kobo, Everand,
Wattpad, Boitoi, Rokomari) — 47 features (20 Must / 15 Should / 12 Nice)
+ 35 phased features (X1–X35). Full research page:
`learnvow-features-research` artifact.

### 6.1 Must-have for launch (20)

| # | Feature | Status in LearnVow |
|---|---|---|
| M1 | Bundled Bengali font reader (Light / Sepia / Dark) | In prototype |
| M2 | Offline download + cross-device sync (position, highlights, notes) | In prototype |
| M3 | Highlights, notes, bookmarks + Notebook view | In prototype |
| M4 | Font size / font choice / line spacing / themes | Partial in prototype — text size, line spacing, themes present; font-family picker (serif/sans) being added 2026-11-11 |
| M5 | In-book search | **Gap found 2026-11-11 — NOT in prototype yet; being added 2026-11-11 (search icon in reader toolbar)** |
| M6 | Free sample / Look Inside before buying | In prototype |
| M7 | Search, categories, bestsellers, sort (price, popularity, newest, rating, A–Z) | In prototype — sort added 2026-11-11 |
| M8 | Trending now + New this week (Discover) | Added 2026-11-11 |
| M9 | Gift a book | Added 2026-11-11 |
| M10 | Manual bKash/Nagad payment + TrxID verification queue + audit log | In prototype (duplicate-TrxID flag added 2026-11-11) |
| M11 | Subscription ৳99/month, 7-day trial, manage / renew / cancel | In prototype |
| M12 | Per-book purchase, My Library, bought books stay forever | In prototype |
| M13 | Audiobook player — speed, sleep timer, chapters, offline | In prototype |
| M14 | Ratings + reviews (read and write, reply by author) | In prototype |
| M15 | Author portal — publish, price, print permission, earnings, payout | In prototype |
| M16 | Published royalty ledger (80% — sale vs subscription-read, separate) | In prototype (pool rule as proposed — 80% of subscription pool by reading time; **not yet approved**, so the prototype screens calling it "settled" need rewording once you decide) |
| M17 | Admin — catalogue, payment queue, POD queue, coupons, refunds, roles, analytics | In prototype |
| M18 | Tokenised account-bound access (no raw EPUB) + buyer watermark, 3-device limit | Added 2026-11-11 (Book Protection & DRM screen) |
| M19 | Author follow + new-book alerts | Added 2026-11-11 |
| M20 | Bengali dictionary in the reader (tap a word → English + Bengali meaning) | Added 2026-11-11 |

### 6.2 Should-have soon (15)

- S1 Smart recommendations (For You — "Because you are reading…") — added to prototype
- S2 Collections, Series & Shelves — added to prototype
- S3 Reading goals, streaks, stats — in prototype
- S4 Coupons / discount codes — in prototype (Admin)
- S5 Refer & Earn — added 2026-11-11 (invite code, both get 7 days free Premium;
  no referral programme found on any of the 7 researched platforms — differentiator)
- S6 Shareable quote cards — in prototype (Share)
- S7 Author analytics v2 (reading time, completion, geography)
- S8 Self-serve print-on-demand ordering
- S9 Wishlist — in prototype
- S10 Notifications (new book, payout, order status) — in prototype
- S11 My Vocabulary & Flashcards — added to prototype
- S12 Author promotions (free days, discounts) — added to prototype
- S13 Text-to-Speech for any book — added to prototype
- S14 Pre-orders — added to prototype
- S15 Saved payments & auto-renew — added to prototype (activates when gateway arrives)

### 6.3 Nice-to-have later (12)

- N1 Book clubs / buddy reads — Reading Circles added to prototype (Phase 3)
- N2 Inline comments (Wattpad-style) — later, with moderation
- N3 Social feed / follow readers — later
- N4 Full LCP / Adobe DRM — not planned; watermarking is the chosen model
- N5 AI narration / AI insights — later
- N6 Own-file import (like Boitoi) — later
- N7 Gamification (badges, challenges) — later
- N8 Family / kids profiles — Family & Child Profiles added to prototype
- N9 Tiered / yearly plans — later (yearly discount when gateway arrives)
- N10 Copyright & takedown flow — added to prototype
- N11 Web reader (read in browser, not only app) — **re-thought 2026-11-11: this cannot be "later". The plan is website first, then apps, so reading in the browser is core to launch (Phase 1), not a Nice-to-have. Moved to Must-have for the website launch.**
- N12 International payments (merchant of record) — later, with international launch

### 6.4 Phased roadmap (X1–X35, from research)

- **Before launch (13):** sort, author follow, gift, dictionary, trending, referral,
  DRM/watermark, duplicate-TrxID flag, pool rules, collections, TTS, For You,
  **web reader in the browser (re-thought 2026-11-11 — website first means this is launch core)**.
- **3–6 months (10):** author promotions, pre-orders, vocabulary, coupons v2,
  smart recommendations v2, saved payments, auto-renew, gateway migration,
  author analytics v2, self-serve POD.
- **6–12 months (6):** book clubs, inline comments, gamification, kids profiles,
  yearly plans, own-file import.
- **International (6):** merchant of record, foreign-author KYC/tax, public-domain
  gating by country, multi-currency prices, international POD, GDPR/consent.

## 7. UI/UX prototype — 85 screens (2026-11-11)

Artifact: `learnvow-ui-ux-prototype` — Mobile + Tablet + Web, English + Bengali,
role filter (All / Guest / Reader / Author / Admin / Super Admin / Print Partner / Support),
each screen labelled with its role.

| Role | Screens |
|---|---|
| Guest | 7 |
| Reader | 34 |
| Author | 12 |
| Admin | 15 |
| Super Admin | 10 |
| Print Partner | 4 |
| Support | 3 |
| **Total** | **85** |

Key flows: Splash → Onboarding → Language → Login/Register/OTP → Home → Browse/
Discover → Book Detail → Reader / Audiobook → Library → Premium → Manual Payment
(TrxID) → Print Order → Author Studio → Admin → Super Admin.

Design system: warm cream paper #FDF8EE / #FAF5EA, deep green #1B5E3B / #0D3A26,
navy #14304A, amber #D97706 / #E9A13B for CTA only; Hind Siliguri UI,
Noto Serif Bengali / Literata reading; tagline শেখার অঙ্গীকার on splash.

Design review (browser, design-only, 2026-11-11): 6.5/10 overall,
Mobile English ~7.5/10; Web/Tablet and partial Bengali dragged the score down.
All 10 design weaknesses from that review were fixed afterwards
(real Web/Tablet layouts, scroll pill, real covers, larger ৳, full Bengali,
fixed earnings math).

## 8. What is still open

- **Roles model + subscription pool model — approval still pending.** Asked 2026-11-11 (main chat, 10:35 UTC): approve the revised 5-role model? Keep the subscription pool as proposed (reading-time split, 10 min / 10% qualifying read, monthly bKash, ৳500 minimum)? No answer yet. Do not treat the pool as decided in the product plan or Laravel build until you approve it.
- What exactly ৳99 Premium includes (all books vs a subset / unlocks) — to be decided
  before launch; the prototype assumes all paid books + audiobooks.
- POD partner, cost and delivery time — no written quote yet.
- Manual-payment approval SLA / grace period after TrxID submission.
- Boitoi subscription after June 2026 and Rokomari subscription/audiobook launch —
  could not be verified in research.
- Launch month — not decided yet.
- Logo — to be made later.

## 9. Where everything lives

- Project folder: `~/workspace/muse ai/project/LearnVow/` — README, this file, roles file
  (`docs/roles-and-permissions.md`), design, code (empty, not started), books.
  The old path `~/workspace/learnvow/` still works (it links to the same folder).
  ⚠️ This is the local workspace folder, **not** Google Drive — no `muse ai` folder
  was found in Google Drive when checked 2026-11-11 17:34 Dhaka, so the Drive
  copy the user asked for at 11:11 UTC still needs to be created in Drive.
- Research: `~/workspace/research_notes/ebook-platform-features-research-20261111-1003/`
- Delivered pages (in `~/workspace/your_files/`): market research, business plan,
  product plan, Stitch prompts (33), international plan, features research,
  UI/UX prototype (85 screens), Prompt Engineering demo ebook PDF.
