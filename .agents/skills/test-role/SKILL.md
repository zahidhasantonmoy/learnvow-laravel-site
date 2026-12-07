---
name: test-role
description: >-
  Deeply audit one LearnVow role (guest, reader, author, admin, super-admin, support, or print-partner)
  combining live browser testing (1280x800 & 375x812, EN & BN) with codebase inspection, saving a
  standardized Bangla QA report and screenshots into qa-reports/YYYY-MM-DD/.
---

# `/test-role` — Single-Role Deep QA & Security Audit

Invoke as `/test-role <role>` (e.g., `/test-role author`, `/test-role reader`, `/test-role support`). Optional second argument: target base URL (default `https://vynixcore.top`).

## Role Map (Verified Against Real Codebase)

| Role | Report Filename | Primary Routes / Panels | Forbidden Probes (`403`/`404`/`401`) | Targeted Pest Tests (`laravel/tests/Feature/`) |
| :--- | :--- | :--- | :--- | :--- |
| `guest` | `01-guest-report.md` | `/`, `/bn`, `/books`, `/clubs`, `/login`, `/reader/{slug}`, `/robots.txt`, `/sitemap.xml`, `/llms.txt`, `/api/v1/health`, `/api/v1/categories`, `/api/v1/dictionary?word=book` | `/admin`, `/my-library`, `/author/dashboard` (`302`), `/api/v1/me` & `/api/v1/gateway/ping` (`401` JSON without `Accept`), paid `/api/v1/books/{slug}/download-free` (`403`) | `GuestQaCycleOneTest.php`, `PublicCatalogAndSeoTest.php`, `LocaleResolutionTest.php` |
| `reader` | `02-reader-report.md` | `/my-library`, `/offline-library`, `/wishlist`, `/collections`, `/vocabulary`, `/notifications`, `/referrals`, `/account/profile`, `/account/devices`, `/orders`, `/wallet`, `/subscription`, `/phone/verify`, `/support`, `/print-orders` | `/admin`, `/author/dashboard`, `/print-partner` (`403`), `/api/v1/author/dashboard` (`403`), paid `/api/v1/books/{slug}/chapters/1` without `?mode=sample` (`403`) | `ReaderAndGoldenPathQaTest.php`, `ReaderAndStreamingTest.php`, `BillingAndSubscriptionTest.php`, `EmailVerificationPurchaseGateTest.php` |
| `author` | `03-author-report.md` | `/become-author`, `/author/dashboard`, `/author/books`, `/author/books/create`, `/author/analytics`, `/author/payouts`, `/author/promotions`, `/author/settings`, `/author/print-copies` | `/admin`, `/print-partner` (`403`), another author's `/author/books/{other}/edit` (`403`), `/author/payouts/{other}/statement` (`404`) | `AuthorQaCycleOneTest.php`, `AuthorStudioTest.php`, `AuthorApplicationFlowTest.php` |
| `admin` | `04-admin-report.md` | `/admin`, `/admin/payments`, `/admin/orders`, `/admin/transactions`, `/admin/subscriptions`, `/admin/books`, `/admin/authors`, `/admin/author-payouts` (read-only), `/admin/print-orders`, `/admin/coupons`, `/admin/categories`, `/admin/banners`, `/admin/pages`, `/admin/reports`, `/admin/sms-broadcast` | `/admin/users`, `/admin/roles`, `/admin/settings`, `/admin/audit-logs`, `/admin/backups`, `/admin/sms-gateway` (`403`), `/admin/books/{id}/edit` (`404`), `/admin/authors/{id}/edit` (`404`) | `AdminQaCycleOneTest.php`, `FilamentPanelsAndOperationsTest.php`, `SmsBroadcastTest.php` |
| `super-admin` | `05-super-admin-report.md` | `/admin/settings`, `/admin/users`, `/admin/roles`, `/admin/devices`, `/admin/audit-logs`, `/admin/backups`, `/admin/maintenance`, `/admin/protection`, `/admin/pool`, `/admin/ai-features`, `/admin/sms-gateway`, `/admin/sms-broadcast`, `/admin/exports/orders`, `/admin/exports/payouts` | Single Super Admin invariant: cannot create 2nd `super-admin`, cannot ban self, cannot rename `super-admin` role | `SuperAdminQaCycle1Test.php`, `RolesPoliciesAndFilamentTest.php`, `SmsPaymentGatewayTest.php` |
| `support` | `06-support-report.md` | `/admin/support-tickets`, `/admin/support-tickets/{id}`, `/admin/escalations`, `/admin/reviews`, `/admin/faqs`, `/admin/reports` (NO `Direct Hide / Unhide Book` button!) | `/admin/books`, `/admin/payments`, `/admin/orders`, `/admin/settings`, `/admin/users`, `/admin/audit-logs`, `/admin/sms-gateway` (`403`) | `SupportQaCycle1Test.php` |
| `print-partner` | `07-print-partner-report.md` | `/login` (must redirect to `/print-partner`), `/print-partner/assigned-print-orders`, `/print-partner/history`, `/print-partner/profile` (EN & BN) | `/admin`, `/author/dashboard` (`403`), unassigned `/print-partner/assigned-print-orders/{other}` (`404`) | `PrintPartnerQaCycleOneTest.php`, `PrintAndLaunchPrepTest.php` |

---

## Execution Steps

1. **Setup & Isolation:**
   - Resolve today's report folder: `qa-reports/YYYY-MM-DD/` and `qa-reports/YYYY-MM-DD/screenshots/`.
   - Read test credentials from `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt` if present (or ask the owner; NEVER commit credentials or print passwords in reports).
   - Launch a fresh **isolated browser context** (never reuse cookies from another role).
   - Consult `docs/03-roles-and-permissions.md` and `docs/12-prototype-v3.21.html` (via browser, never reading raw prototype HTML source) for prototype parity checks.

2. **Browser & Functional Audit (7 Dimensions):**
   - **A1 Auth & `bfcache`:** Test invalid login error, valid login redirect, and **Logout → Browser Back button** (must redirect to login with zero cached private data).
   - **A2 Happy Path + Persistence:** Submit key forms prefixed with `[QA-TEST]`, reload page, and confirm DB persistence & cross-role data flow.
   - **A3 Sad Path:** Submit empty/invalid forms, confirm clear validation feedback (no 500s).
   - **A4 RBAC & IDOR:** Probe every forbidden route in the table above and confirm exact `401`/`403`/`404`.
   - **A5 Responsive, Console & Images:** Check both **`1280×800`** and **`375×812`** for `scrollWidth <= innerWidth`, `0` console errors (including `Permissions policy violation: unload`), `0` failed network assets, and `0` broken images.
   - **A6 Bilingual (`EN` & `BN`):** Verify full Bangla translations, formal pronoun **`আপনি`**, Bengali numerals on both sides (`★ ৫/৫`), and mobile drawer links (`Reading Circles`, `Digits`).
   - **A7 Performance:** Flag any page taking `> 3000ms` total load time.

3. **Codebase Root-Cause Inspection:**
   - For every observed issue, trace the exact file and line number in `laravel/` (controllers, Filament resources, Blade views, services, middleware).
   - Check relevant Filament resources/controllers for N+1 queries (`with()`), missing `authorize()`, missing pagination, or `formatStateUsing()` on null/array columns.

4. **Write Standardized Bangla Report:**
   - Save screenshots as `qa-reports/YYYY-MM-DD/screenshots/<role>-NN-<slug>.png` and link with relative paths (`screenshots/...`).
   - Save report to `qa-reports/YYYY-MM-DD/<01..07>-<role>-report.md` with:
     - **সারসংক্ষেপ:** মোট সমস্যা (`P0 / P1 / P2`), `OPEN` সংখ্যা, Production-Readiness মন্তব্য।
     - **সমস্যার তালিকা টেবিল:** `ID | Severity | Status | Area | Page/Route | কী হচ্ছে | কী হওয়া উচিত | Repro ধাপ | Evidence | Code location | Root cause` (default Status: `OPEN`).
     - **যা ঠিক আছে (পরে আবার টেস্ট করতে হবে না)**, **Data-flow verification টেবিল**, **Performance নোট**, ও **`[QA-TEST]` ক্লিনআপ তালিকা**।
