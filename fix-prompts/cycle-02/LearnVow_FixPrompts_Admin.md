# LearnVow Cycle-02 — Fix Prompt Pack: ADMIN

```text
Fix every Cycle-02 Admin defect below (write Pest regression tests for each):

1. [P1 — C2-ADMIN-001 / ADM-SEC-1] Live Unmasked bKash on `/admin/authors/1` + Unmerged `fix/qa-2026-12-28` Drift
   - Root cause: Live `https://vynixcore.top/` is on `origin/main` (`0bd0324`), missing the 8 commits on `fix/qa-2026-12-28` (`bce8281`, incl. `a993abd` masking, `4930f05` coupon <=100%, `14d24f8` soft-deleted book titles, `b8a8106` KPIs/cod_confirmed, `4888a61` nav badges/FAQ plural).
   - Fix: Review, merge `fix/qa-2026-12-28` into `main` (after fixing P0s), and deploy to cPanel per `.agents/skills/cpanel-deploy/SKILL.md`.

2. [P0 — C2-ADMIN-002 / SUP-BUG-1] ViewSupportTicket Fatal HTTP 500
   - Root cause: laravel/app/Filament/Resources/SupportTicketResource/Pages/ViewSupportTicket.php:61 calls `replySupportTicket()` instead of `replyToSupportTicket()`.
   - Fix: Call `replyToSupportTicket(ticket:, actor: auth()->user(), ...)` (matches `SupportTicketResource`).

3. [P1 — C2-ADMIN-003] `print_pdf` Refund Does NOT Revoke `PdfDownload`
   - Root cause: laravel/app/Services/BillingService.php:805-974 revokes `UserBook`, `OfflineDownload`, and `GiftCode`, but skips `PdfDownload`.
   - Fix: Add `PdfDownload::query()->where('order_id', $order->id)->whereNull('revoked_at')->update(['revoked_at' => now()])` inside the refund transaction.

4. [P1 — C2-ADMIN-004] `wallet_topup` Refund Drives Account Balance Negative
   - Root cause: laravel/app/Services/BillingService.php:805-974 posts negative `debit_refund_reversal` without checking current balance.
   - Fix: Check current balance >= refund amount before allowing top-up refund (throw ValidationException with clear message if spent, unless audited Super Admin override).

5. [P1 — C2-ADMIN-005] Dead Homepage `$banners` & Ignored `starts_at`/`ends_at` Schedule
   - Root cause: laravel/app/Services/BookService.php:71-75 ignores `starts_at`/`ends_at`; laravel/resources/views/catalog/home.blade.php never renders `$banners`; `BannerResource.php:86` has no `link_url` scheme check.
   - Fix: Filter `where(starts_at null or <= now)->where(ends_at null or >= now)` in `BookService`, render `$banners` in `home.blade.php` (and `home_mid`/`catalog_top` if active), and validate `link_url` starts with `https://`, `http://`, or `/`.

6. [P1 — C2-ADMIN-006 / ADMIN-005] Mandatory 2FA for Admin
   - Root cause: laravel/app/Providers/Filament/AdminPanelProvider.php:44 (`isRequired: false`).
   - Fix: Require TOTP 2FA enrollment for `admin` and `super-admin` after owner enrolls recovery codes.

7. [P2 — C2-ADMIN-007] Coupon Date Validation (`after:starts_at`) & Fixed Cap
   - Root cause: laravel/app/Filament/Resources/CouponResource.php:122-137.
   - Fix: Add `->after('starts_at')` on `expires_at` and sensible upper bound on `fixed_poisha`. Also decrement `coupons.used_count` on refund/cancellation and move increment or lock with `lockForUpdate()` in `BillingService.php:159`.

8. [P2 — C2-ADMIN-008 / ADM-BUG-2] Missing Delete Actions on Categories/Pages/Banners + Unwired CMS Pages
   - Root cause: CategoryResource, PageResource, BannerResource lack `DeleteAction`; `pages` table has no public route.
   - Fix: Add policy-gated `DeleteAction` (with in-use books guard on Categories so deletion fails cleanly if books exist). Wire published CMS `pages` to a public route `/p/{slug}` + `/sitemap.xml` (or deprecate cleanly).

9. [P2 — C2-ADMIN-009] `PrintOrderResource` Type Filter & `print_pdf` Assignment Guard
   - Root cause: laravel/app/Filament/Resources/PrintOrderResource.php allows assigning a Print Partner to `print_pdf` rows and lacks a `type` filter.
   - Fix: Add `SelectFilter::make('type')` and restrict `Assign Partner` visibility/service check strictly to `$record->type === 'bd_pod'`.

10. [P2 — C2-ADMIN-010] `CatalogCache` Not Flushed on Banner / Category / Promotion / Author Updates
    - Root cause: Only `BookObserver.php:36-44` calls `CatalogCache::flush()`.
    - Fix: Flush `CatalogCache` on `saved`/`deleted` for `Banner`, `Category`, `AuthorPromotion`, and `Author`.

11. [P3 — C2-ADMIN-011 / C2-ADMIN-012] Minor Guards
    - Restrict `BookResource.php:185` `Approve` action to `status === 'in_review'` (do not publish unsubmitted `draft`s).
    - Add explicit `->authorize(...)` to `AuthorPromotionResource.php:111` `Cancel` action.
    - Warn/block accidental approval of `amount_mismatch=true` payments unless Admin explicitly checks override confirmation.
```
