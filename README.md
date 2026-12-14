# LearnVow — শেখার অঙ্গীকার

**LearnVow** is a Bangladesh-first bilingual (English & Bengali) ebook and audiobook platform designed for web, mobile (Flutter), and an in-app WebView reader, backed by a single Laravel 13 codebase.

---

## Project Overview

- **Market & Language:** Built primarily for Bangladeshi readers, West Bengal, and the Bengali diaspora. English is served as the default root locale with a full first-class Bengali (`/bn`) experience; user-selected language always overrides IP location.
- **Reading & Listening:** Readers can browse free and public-domain books, purchase individual ebooks/audiobooks permanently, or subscribe to **LearnVow Premium** (`৳99/month` with a 7-day free trial) for unlimited catalog access and ad-free reading.
- **Publishing & Print:** Authors publish ebooks and audiobooks from the Author Studio (add-on role on their Reader account), opt into local Print-on-Demand (POD) or watermarked licensed print-ready PDFs, and earn **80% of net revenue** (after payment fees), with monthly bKash payouts (minimum `৳500`).
- **Content Protection:** Paid books are served via authenticated chapter streaming using short-lived Cloudflare R2 signed URLs and per-buyer social-DRM watermarking (3-device limit) rather than raw EPUB downloads. Free/public-domain books remain DRM-free.
- **Payments at Launch:** Manual bKash/Nagad Send Money with `TrxID` submission, duplicate-`TrxID` detection, Admin verification queue, and an Android SMS OTP & Payment Verification Gateway (`android-app/sms-payment-gateway-android/`). All money math is stored in integer poisha (`৳1 = 100`).

---

## 7-Role Access Model

LearnVow strictly separates **Role** (what you can do), **Plan** (what you can read: Free / Pay-per-book / Premium), and **Status** (active / trial / expired / suspended / banned / pending-approval):

1. **Guest** — Browse catalog, search, read first-chapter free samples, register/login.
2. **Reader** — Default role for all logged-in users; library, bookmarks, highlights, notes, vocabulary/quizzes, reading progress sync, audiobooks, print orders, referrals, and support tickets.
3. **Author** — Add-on role on the same Reader account (pending Admin approval); publish books/audiobooks, configure pricing and print permissions, track sales/reading-time shares, and request payouts.
4. **Admin** — Verify manual TrxID payments, approve books/authors, manage orders, print queue, coupons, categories, banners, and broadcasts (cannot alter platform settings, revenue shares, roles, or approve payouts).
5. **Super Admin** — Single owner account with full control over platform settings, pricing, roles, payout approvals, backups, audit logs, and SMS gateway configuration.
6. **Support / Moderator** — Triage and reply to support tickets, moderate reviews, manage FAQs, and escalate reports.
7. **Print Partner** — External fulfillment role with isolated access to assigned print orders and status/tracking updates.

---

## Tech Stack

- **Backend & API:** Laravel 13 (`^13.0`), PHP `^8.3` (8.4 in production), Laravel Sanctum (cookie + Bearer token auth), Laravel Socialite, Laravel Scout, Filament Admin, Spatie (`permission`, `medialibrary`, `activitylog`, `backup`), DomPDF, Maatwebsite Excel.
- **Frontend & Reader:** Server-rendered Blade + Livewire + Alpine.js + Tailwind CSS v4 (`@tailwindcss/vite`) + Vite, `epub.js`, `pdfjs-dist`, and self-hosted Bengali/reading fonts (`@fontsource/noto-serif-bengali`, `@fontsource/noto-sans-bengali`, `@fontsource/hind-siliguri`, `@fontsource/literata`).
- **Storage & Infra:** MySQL 8, Redis (`predis`), Cloudflare R2 (`league/flysystem-aws-s3-v3`), cPanel deployment scripts.
- **Mobile & Gateway:** Flutter app (`android-app/learnvow-flutter/`) + Android SMS OTP & bKash/Nagad Payment Gateway (`android-app/sms-payment-gateway-android/`).
- **Testing:** Pest (`pestphp/pest` + `pestphp/pest-plugin-laravel`).

---

## Repository Structure

| Path | Purpose |
|---|---|
| [`laravel/`](laravel/) | Core Laravel 13 web app, Filament panels, Livewire components, REST API (`/api/v1/*`), and Pest tests |
| [`android-app/learnvow-flutter/`](android-app/learnvow-flutter/) | Flutter mobile client (Android & iOS) |
| [`android-app/sms-payment-gateway-android/`](android-app/sms-payment-gateway-android/) | Android SMS OTP & bKash/Nagad payment verification gateway app |
| [`docs/`](docs/) | Product overview, roles & permissions, feature specs, architecture plan, and UI/UX prototype |
| [`deploy/`](deploy/) | cPanel deployment and post-deploy automation scripts |
| [`scripts/`](scripts/) | Utility scripts (e.g., R2 book preparation) |
| [`CPANEL-DEPLOY-GUIDE.md`](CPANEL-DEPLOY-GUIDE.md) | Production deployment guide for cPanel |
| [`LAUNCH-CHECKLIST.md`](LAUNCH-CHECKLIST.md) | Pre-launch verification checklist |

---

## Local Setup & Verification

```bash
cd laravel
composer setup
```

Start local development services (server, queue listener, Pail logs, Vite):

```bash
cd laravel
composer dev
```

Run the Pest test suite:

```bash
cd laravel
php artisan test
```

> **Note:** On Windows PowerShell 5.1, separate chained commands with `;` rather than `&&` (for example: `Set-Location laravel; php artisan test`).

---

## Documentation

- [Project Overview & Business Model](docs/09-project-overview.md)
- [Roles & Permissions](docs/03-roles-and-permissions.md)
- [Feature List (128 Features)](docs/01-features-128.html)
- [Product & Architecture Plan](docs/02-product-plan.html)
- [cPanel Deployment Guide](CPANEL-DEPLOY-GUIDE.md)
