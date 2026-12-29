# LearnVow Test Cycle-02 — Admin Role Report

> **Role:** `admin` | **Panel:** `/admin` (Filament) | **Test Account:** `admin@learnvow.test` (live) & in-memory Pest/SQLite verification  
> **Live Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) | **Local Branch Tested:** `fix/qa-2026-12-28 @ bce8281` (`281 passed, 4089 assertions`)  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (1 P1 live drift + 1 P1 policy/business logic gap + 4 P2 gaps)

---

## 1. Executive Summary

- **Live RBAC Boundary:** **100% PASS** — across 77 probed URLs (`live-rbac-matrix.csv`), Admin received `200` on all 23 authorized Admin/Support resources and **`403` on all 16 Super-Admin-only governance routes** (`/admin/users`, `/roles`, `/devices`, `/audit-logs`, `/settings`, `/pool`, `/maintenance`, `/backups`, `/protection`, `/ai-features`, `/sms-gateway`, `/exports/orders`, `/exports/payouts`), `/author/*`, and `/print-partner/*`.
- **`ADMIN-002` Payout Boundary:** **FIXED / PASS** — `/admin/author-payouts` is strictly read-only for Admin; `Gate::forUser($admin)->allows('approve', $payout)` returned **`false`** (`c2-bug-proofs.json`).
- **Deployment Drift Detected:** Live production (`0bd0324`) does **NOT** yet include the 8 commits on `fix/qa-2026-12-28` (`bce8281`), so `ADM-SEC-1` (unmasked bKash on `/admin/authors/1`), `ADM-BUG-1` (coupon `>100%`), `ADM-BUG-3/4/5/6` remain **STILL-OPEN on live** despite being fixed on the unmerged branch.
- **Unfixed Defects on Both Live & Branch:** `ADM-BUG-2` (missing Delete actions on Categories/Pages/Banners), `B5-PRICE-008` (no server block against approving mismatched amounts), `B5-PRICE-018` (`PdfDownload` not revoked on refund + wallet top-up refund can drive balance negative), `B4-MERCH-001` (dead homepage `$banners` & ignored `starts_at`/`ends_at`).

---

## 2. Role Coverage Table

| Route / Screen | Role Allowed | Test ID | Result | Evidence |
|---|---|---|---|---|
| `/admin/login` | Guest / Staff | `B1-ADMIN-001` | PASS | Live `200`, Filament auth works |
| `/admin` (Operations Dashboard) | Admin, SA, Support | `B0-ADMIN-003`, `B1-ADMIN-002` | WARN | Live `200`; `ADM-BUG-5` KPI subtitle fixed on `bce8281` (not deployed) |
| `/admin/profile` (Optional 2FA) | Admin, SA, Support | `B0-ADMIN-001`, `B1-ADMIN-001` | WARN | Live `200`; 2FA is optional (`isRequired: false`), not mandatory |
| `/admin/payments` | Admin, SA | `B1-ADMIN-003`, `B5-PRICE-007/008` | WARN | Live `200`; approve/reject audited, but `approvePayment` allows mismatched amount |
| `/admin/books` | Admin, SA | `B1-ADMIN-004`, `B3-CONTENT-007` | WARN | Live `200`; approves `draft` unsubmitted books; no edit/featured UI |
| `/admin/authors`, `/admin/authors/1` | Admin, SA | `B0-ADMIN-004`, `B1-ADMIN-005` | **FAIL (Live)** | Live `200` `has_unmasked_017=True\|has_masked=False` (`ADM-SEC-1` drift) |
| `/admin/orders` | Admin, SA | `B1-ADMIN-006`, `B5-PRICE-018` | **FAIL** | Live `200`; `PdfDownload` not revoked on refund; negative wallet top-up refund |
| `/admin/author-payouts` | Admin (R/O), SA (R/W) | `B0-ADMIN-002`, `B1-ADMIN-011` | **PASS** | Live `200`; `Gate::allows('approve') = false` verified |
| `/admin/subscriptions` | Admin, SA | `B0-ADMIN-003`, `B1-ADMIN-007` | PASS | Live `200`; read-only |
| `/admin/transactions` | Admin, SA | `B0-ADMIN-003`, `B1-ADMIN-008` | PASS | Live `200`; Account Balance read-only ledger |
| `/admin/print-orders` | Admin, SA | `B1-ADMIN-009`, `B7-PRINT-002` | WARN | Live `200`; lacks `type` filter; allows assigning partner to `print_pdf` |
| `/admin/coupons`, `/create`, `/{id}/edit` | Admin, SA | `B0-ADMIN-005`, `B1-ADMIN-010` | **FAIL (Live)** | Live `0bd0324` lacks `maxValue(100)` fix (`4930f05` unmerged); no `after:starts_at` |
| `/admin/readers` | Admin, SA | `B1-ADMIN-012` | PASS | Live `200`; strictly read-only |
| `/admin/categories`, `/create`, `/{id}/edit` | Admin (no delete), SA | `B1-ADMIN-013`, `B4-MERCH-004` | WARN | Live `200`; no Delete UI (`ADM-BUG-2`); no `CatalogCache::flush()` |
| `/admin/banners`, `/create`, `/{id}/edit` | Admin, SA | `B1-ADMIN-014`, `B4-MERCH-001` | **FAIL** | Live `200`; banners never rendered on `/`, schedule ignored, no `link_url` scheme check |
| `/admin/pages`, `/create`, `/{id}/edit` | Admin (no delete), SA | `B1-ADMIN-015` | WARN | Live `200`; no public route renders CMS `pages`; no Delete UI (`ADM-BUG-2`) |
| `/admin/author-promotions` | Admin, SA | `B1-ADMIN-016` | WARN | Live `200`; `Cancel` action lacks `->authorize()`; `ADM-BUG-3` unmerged |
| `/admin/support-tickets`, `/escalations`, `/reports`, `/reviews`, `/faqs`, `/sms-broadcast` | Support, Admin, SA | `B1-ADMIN-017` | **FAIL** | All live `200`, but `ViewSupportTicket.php:61` crashes HTTP 500 on reply |
| 16 Super-Admin-Only Routes + `/author/*` + `/print-partner/*` | Blocked | `B1-ADMIN-020` | **PASS** | All returned **`403`** in `live-rbac-matrix.csv` |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-ADMIN-001` | Admin sees unmasked author bKash payout number on live (`ADM-SEC-1` drift) | P1 | Admin, Author | Pair 13 (Admin–Author) | Signed in as `admin@learnvow.test` | `GET https://vynixcore.top/admin/authors/1` | Masked `••••XXXX` (only SA sees unmasked) | Live HTML contains raw `017\d{8}` (`has_unmasked_017=True\|has_masked=False`) | `live-rbac-matrix.csv` row `Admin,/admin/authors/1` | Unmerged fix `a993abd` on `fix/qa-2026-12-28` not deployed to live `0bd0324` (`AuthorResource.php`) | Merge `fix/qa-2026-12-28` → `main` and deploy to cPanel |
| `C2-ADMIN-002` | `ViewSupportTicket` Reply action crashes HTTP `500` (`SUP-BUG-1`) | P0 | Admin, Support, Reader | GP Step 11 | Ticket exists in `/admin/support-tickets/{id}` | Click `Reply to Ticket` on View page | Reply saved, status updated | Fatal `Call to undefined method AdminOperationsService::replySupportTicket()` | `c2-bug-proofs.json` `P0_SUP_BUG_1_METHOD_EXISTS` (`false`) | `laravel/app/Filament/Resources/SupportTicketResource/Pages/ViewSupportTicket.php:61` | Rename call to `replyToSupportTicket(...)` with `actor: auth()->user()` |
| `C2-ADMIN-003` | `print_pdf` refund does NOT revoke `PdfDownload` access | P1 | Admin, Reader | B5 Refund Flow | Paid `print_pdf` order refunded | Call `BillingService::refundOrder()` on `print_pdf` order | `PdfDownload.revoked_at` set, further downloads blocked | `order.status='refunded'`, `pdf_download.revoked_at = null` | `c2-bug-proofs.json` `P1_PRINT_PDF_NOT_REVOKED_ON_REFUND` | `laravel/app/Services/BillingService.php:805-974` | Add `PdfDownload::where('order_id', $order->id)->update(['revoked_at'=>now()])` inside refund transaction |
| `C2-ADMIN-004` | `wallet_topup` refund drives Account Balance negative if already spent | P1 | Admin, Reader | B5 Refund Flow | Reader tops up `৳100`, spends `৳100`, Admin refunds top-up | Call `BillingService::refundOrder()` on spent `wallet_topup` | Guard rejects refund (or flags manual clawback) | Balance becomes **`-10000` poisha (`-৳100.00`)** | `c2-bug-proofs.json` `P1_WALLET_REFUND_NEGATIVE_BALANCE` | `laravel/app/Services/BillingService.php:805-974` | Check current balance >= top-up amount (or require SA override + audit alert) |
| `C2-ADMIN-005` | Homepage banners never rendered & schedule (`starts_at`/`ends_at`) ignored | P1 | Admin, Guest | B4 Merchandising | Create active/expired/future banner in `/admin/banners` | Load `/` and inspect `BookService::getHomeRails()` | Only active in-window banners render on Home/Catalog | Returned BOTH `"Expired Banner"` & `"Future Banner"`; `home.blade.php` never renders `$banners` | `c2-bug-proofs.json` `P1_BANNER_SCHEDULE_IGNORED` + `live-home.html` | `laravel/app/Services/BookService.php:71-75`, `laravel/resources/views/catalog/home.blade.php` | Filter `starts_at`/`ends_at` in `BookService`, render `$banners` in Blade, validate `http/https/` URL scheme in `BannerResource.php:86` |
| `C2-ADMIN-006` | Optional (not mandatory) 2FA for Admin (`ADMIN-005`) | P1 | Admin | B9 Security | Admin logs into `/admin/login` without TOTP | Visit `/admin` with no `app_authentication_secret` | Mandatory 2FA enrollment for privileged staff | Allowed straight into `/admin` | `AdminPanelProvider.php:42-45` | `laravel/app/Providers/Filament/AdminPanelProvider.php:44` (`isRequired: false`) | Enable `isRequired: true` for `admin`/`super-admin` (or staged rollout after owner enrolls) |
| `C2-ADMIN-007` | Percentage coupon `>100%` accepted on live (`ADM-BUG-1` drift) & missing `after:starts_at` | P2 | Admin | B5 Coupons | On live `0bd0324` | Create coupon `type=percent`, `value=150` | Rejected `<= 100%` and `expires_at > starts_at` | Live `0bd0324` lacks `4930f05`; no `after:starts_at` even on `bce8281` | `CouponResource.php:122-137` + git drift | `laravel/app/Filament/Resources/CouponResource.php:122-137` | Deploy `4930f05` + add `->after('starts_at')` on `expires_at` & cap fixed discount |
| `C2-ADMIN-008` | Missing Delete actions on Categories, Pages, Banners (`ADM-BUG-2`) + CMS Pages unwired | P2 | Admin, Super Admin | B1 Admin CMS | Open `/admin/categories`, `/pages`, `/banners` | Look for Delete / in-use delete guard | Delete action with in-use guard (SA-only for Cat/Page); CMS pages reachable publicly | No Delete buttons; CMS `pages` table never routed publicly | `qa-reports/2026-12-28/admin-preprod-qa-report.md` + route audit | `CategoryResource`, `PageResource`, `BannerResource`, `routes/web.php` | Add `DeleteAction` gated by policy + in-use book check; add `/p/{slug}` route or retire unused `pages` table |
| `C2-ADMIN-009` | `PrintOrderResource` lacks `type` filter & allows assigning partner to `print_pdf` | P2 | Admin, Print Partner | B7 Print | Open `/admin/print-orders` | Open `Assign Partner` on a `print_pdf` row | Only `bd_pod` orders assignable to press partners | Action exposed on all rows; no `type` filter | `PrintOrderResource.php` | `laravel/app/Filament/Resources/PrintOrderResource.php` | Filter `->visible(fn($r) => $r->type === 'bd_pod')` and add `SelectFilter::make('type')` |
| `C2-ADMIN-010` | `CatalogCache` not flushed on Banner / Category / Promotion / Author updates | P2 | Admin, Guest | B4 Merchandising | Update Category `sort_order` or Banner | Immediately reload `/` & `/books` | Storefront reflects update instantly | Stale cache for 10–15 min | `BookObserver.php:36-44` | `laravel/app/Observers/BookObserver.php` | Add observers / `CatalogCache::flush()` calls on `Banner`, `Category`, `AuthorPromotion`, `Author` |
| `C2-ADMIN-011` | `BookResource` Approve action visible on unsubmitted `draft` books | P3 | Admin, Author | B3 Lifecycle | Author saves book as `draft` | Open `/admin/books` | Approve visible on `in_review` only | Visible on `['in_review','draft','rejected']` | `BookResource.php:185` | `laravel/app/Filament/Resources/BookResource.php:185` | Restrict `Approve` visibility to `status === 'in_review'` |
| `C2-ADMIN-012` | `AuthorPromotionResource` Cancel action omits `->authorize()` & soft-deleted titles (`ADM-BUG-3`) | P3 | Admin | B1 Admin | On live `0bd0324` | Inspect `/admin/author-promotions` | Explicit `->authorize()` + preserved soft-deleted titles | No `->authorize()`; `14d24f8` not deployed live | `AuthorPromotionResource.php:111` | `laravel/app/Filament/Resources/AuthorPromotionResource.php:111` | Add `->authorize(...)` and deploy `14d24f8` |
