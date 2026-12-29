# LearnVow Cycle-02 — Fix Prompt Pack: GUEST (Public, SEO, Perf & i18n)

```text
Fix every Cycle-02 Guest / Public / SEO / Performance / i18n defect below (verify live at 360px & 1440px, EN & BN):

1. [P1 — C2-GUEST-001] Launch Catalog Blocker: Zero Paid/Audiobook/Print Books on Live
   - Evidence: Live `GET /api/v1/books` returned `free=184, paid=0, audio=0, bd_pod=0, print_pdf=0`.
   - Fix: Publish/onboard real sellable paid ebooks, audiobooks, and print-enabled titles before public launch; confirm `php artisan learnvow:catalog-health` exits `0`.

2. [P1 — C2-GUEST-002] Private Reading Circles (`is_public=false`) Viewable by Guests & Non-Members
   - Root cause: `ReadingCircleWebController.php:36-67`, `EngagementController.php:405-420`, `ReadingCircleService.php:76-92`.
   - Fix: Enforce `is_public === true` or active membership (or admin/support) on view & join; return `403` otherwise.

3. [P2 — C2-GUEST-003] Add Rate Limiting on Guest-Reachable APIs
   - Root cause: `laravel/bootstrap/app.php` does not call `throttleApi()`; `/api/v1/books/{slug}/search` runs unthrottled `strip_tags()` per call.
   - Fix: Apply `throttle:60,1` on public catalog APIs and `throttle:20,1` on `/api/v1/books/{slug}/search`.

4. [P2 — C2-GUEST-004] Canonical `www` -> Apex `301` Redirect
   - Evidence: `https://www.vynixcore.top/` returned `200 OK` instead of `301`.
   - Fix: Add `RewriteCond %{HTTP_HOST} ^www\.vynixcore\.top$ [NC]` -> `RewriteRule ^ https://vynixcore.top%{REQUEST_URI} [R=301,L]` in `public/.htaccess` (above Laravel front-controller).

5. [P2 — C2-GUEST-005] Missing `Cache-Control` on Fingerprinted JS + Cold `/` `1,159 KB` Payload
   - Evidence: `/build/assets/app-IIG3SEyW.js` & `reader-BlW_KswR.js` have ZERO `Cache-Control` header; CSS/fonts/covers only 7d; 6 covers are `106-171 KB`.
   - Fix: Add LiteSpeed/`.htaccess` `<FilesMatch "\.(js|css|woff2|webp|svg|png|jpg)$">` setting `Cache-Control: public, max-age=31536000, immutable` for hashed `/build/assets/*` files; re-compress cover WebPs >80 KB so cold `/` stays under `1,000 KB`.

6. [P2 — C2-GUEST-006 / B4-MERCH-007] Deterministic Pagination Tie-Breaker & Promo Card Price
   - Root cause: `BookService::applySort()` lacks `->orderByDesc('id')` tie-breaker on `popularity`, `rating`, `price_asc`, `price_desc`, `title_az`; `components/book-card.blade.php:13` ignores active `AuthorPromotion` price.
   - Fix: Append deterministic `id` tie-breaker on every sort and display `effectivePricePoisha()` + `"Promo"` badge on book cards.

7. [P3 — C2-GUEST-007 / C2-GUEST-008] BN Pagination, 404 BN Year, `"1 books found"`, Sitemap & `robots.txt`
   - Publish & translate `resources/views/vendor/pagination/` with `BnNumeral::convert()`.
   - Wrap `date('Y')` in `BnNumeral::convert()` inside `resources/views/errors/404.blade.php:228` and standardize `<title>` brand (`LearnVow`).
   - Fix `"1 books found"` singular/plural using `trans_choice()` in `catalog/browse.blade.php`.
   - Add `Cache-Control: public, max-age=3600` to `SitemapController.php` and add `/blog`, `/blog/{slug}`, `/royalty-policy`, `/publishing-guide`, and published CMS pages to `sitemap.blade.php`.
   - Add `/search`, `/en/my-library`, `/bn/my-library`, `/login`, `/forgot-password`, `/reset-password/`, `/reports` to `public/robots.txt`.

8. [P3 — C2-GUEST-009 / C2-GUEST-010] Email Domain Consistency, 360px Clipping & `Gitanjali` Cover
   - Standardize `/about`, `/contact`, and `/legal/copyright` emails on the single active domain (`LegalAndSeoController.php:56,509`).
   - Fix `Girish Chandra Ghos|` clipping and badge-over-text overlap on scanned covers at `360px` (`components/book-card.blade.php`), hide duplicate English subtitle when identical to title, and replace the scanned library-stamp `Gitanjali` cover image.
```
