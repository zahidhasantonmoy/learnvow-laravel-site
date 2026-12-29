# LearnVow Test Cycle-02 — Guest Role Report

> **Role:** `guest` (implicit unauthenticated visitor) | **Live Context:** Isolated `guest-qa-cycle02` context  
> **Live Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) | **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (Commercial blocker: 0 paid books + `cache`/JS/payload issues + private club leak + unthrottled public APIs + pagination i18n)

---

## 1. Executive Summary

- **Strong Public Foundation:** `0` horizontal overflows across all 28 viewport checks, `0` broken images, `0` console errors, `0` Google Fonts requests, `0` informal `তুমি`/`তোমার`, valid Let's Encrypt TLS 1.3 + `301` HTTP→HTTPS + HSTS + `419` CSRF + clean `robots.txt` AI crawler policy + no `/author/dashboard` in Guest footer!
- **Blocking Gaps:**
  - `184/184` live books are free (**`0` paid, `0` audiobooks, `0` POD, `0` Print-PDF**).
  - Unauthenticated `/api/v1/books`, `/search`, `/dictionary`, `/books/{slug}/search` carry **zero rate limiting**.
  - Private Reading Circles (`is_public=false`) are viewable directly by slug (`ReadingCircleWebController@show`).
  - `https://www.vynixcore.top/` returns `200 OK` (no canonical `301` redirect to apex).
  - Fingerprinted JS bundles (`/build/assets/*.js`) lack `Cache-Control` headers; cold `/` transfer is `1,159 KB` (`> 1 MB` target).

---

## 2. Role Coverage Table

| Route / Screen | Test ID | Result | Evidence |
|---|---|---|---|
| `/`, `/en`, `/bn` (`LV-001`) | `B0-GUEST-001`, `B1-GUEST-001` | WARN | `200` OK, 6 sections, 0 overflow; cold `/` = `1,159 KB`, no banners rendered (`b8-home-360x800-en.png`, `b8-home-1440x900-en.png`) |
| `/books`, `/bn/books` (`LV-016`) | `B1-GUEST-002`, `B4-MERCH-006/007` | **FAIL** | `184` free / `0` paid; **untranslated EN pagination on `/bn/books`** (`Showing 1 to 12 of 184 results`) |
| `/search` (`LV-017`) | `B1-GUEST-002` | WARN | `noindex, follow` OK; `"1 books found"` grammar bug; `gitanjali` = 1 result, `zzzznotabook999` = 0 empty state |
| `/categories/{slug}` (`LV-018`) | `B1-GUEST-003` | PASS | 6 active categories (`fiction` 93, `self-help` 40, `academic` 37, `technology` 9, `history` 4, `islamic` 1) |
| `/books/{slug}`, `/license` (`LV-002`, `LV-049`) | `B1-GUEST-004` | PASS (obs) | `200` OK; 4 JSON-LD blocks, canonical, hreflang; `Gitanjali` scanned stamp cover (`b8-book-gitanjali-360x800.png`) |
| `/reader/{freeSlug}` (`LV-003`, `LV-010`) | `B1-GUEST-014` | **FAIL (i18n/UX)** | PDF.js works; **mixed EN+BN digits** (`page ২ of ২০০`), `28×32` sub-44px toolbar (`b8-reader-gitanjali-360x800-toolbar.png`) |
| `/clubs`, `/clubs/{slug}` (`LV-027`, `LV-094`) | `B1-GUEST-007`, `B9-SEC-010` | **FAIL (P1)** | `show()` / `showClub()` ignore `is_public=false` |
| `/help`, `/bn/help`, `/faq` (`LV-048`) | `B1-GUEST-010` | PASS | `200` / `200` / `301`; formal BN |
| `/blog`, `/bn/blog`, `/blog/{slug}` (`LV-095/096`) | `B0-GUEST-005`, `B1-GUEST-009` | PASS | `200` OK; missing from `/sitemap.xml` |
| `/about`, `/contact`, `/royalty-policy`, `/publishing-guide` | `B1-GUEST-012/013` | WARN | `200` OK; mixed contact email domains (`vynixcore.top` vs `learnvow.com`) |
| `/legal/{terms,privacy,refund,copyright}` (`LV-050`) | `B1-GUEST-011` | WARN | `200` OK; copyright uses `learnvow.com` |
| `/login`, `/bn/login`, `/forgot-password` (`LV-004/011/012/014`) | `B0-GUEST-003/004`, `B1-GUEST-015` | PASS | `200` OK; formal BN; web forgot-password enumerates email |
| `/nonexistent-404-test`, `/bn/nonexistent-404-test` (`LV-097`) | `B0-GUEST-006` | WARN | Branded `404`; BN footer shows ASCII `2026` (`b8-404-bn-1440x900-ascii-year.png`) |
| `/robots.txt`, `/sitemap.xml`, `/llms.txt` | `B10-PROD-009/010` | WARN | AI bots allowed, training bots blocked; sitemap `650` locs `no-cache`, misses `/blog`, `/royalty-policy`, `/publishing-guide` |
| Public `/api/v1/*` + boundary sweep | `B1-GUEST-018/019/020` | WARN | Auth routes return `401`/`302`; **0 `X-RateLimit-*` headers** on guest APIs |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-GUEST-001` | Zero sellable paid books on live (`184/184` free, `0` paid, `0` audio, `0` print) | P1 | Guest, Reader | Launch Blocker (`GUEST-001` partial) | Query `GET /api/v1/books` | Count `is_free=false` across all 4 pages | Sellable paid/audio/POD books live | `free=184, paid=0, audio=0, bd_pod=0, print_pdf=0` | Live API scan | Live production catalog data | Publish/seed real paid, audiobook & POD launch books; run `learnvow:catalog-health` |
| `C2-GUEST-002` | Private Reading Circles (`is_public=false`) viewable by Guest via direct slug | P1 | Guest, Reader | Pair 1 / B9 Security | Private circle exists | `GET /clubs/{privateSlug}` or `GET /api/v1/clubs/{privateSlug}` | `403`/`404` for non-members | Loads circle & posts | `ReadingCircleWebController.php:36-67`, `EngagementController.php:405-420` | Missing `is_public` / membership check | Enforce `abort_unless($circle->is_public \|\| $isMember, 403)` |
| `C2-GUEST-003` | No rate limiter (`throttleApi()`) on guest-reachable APIs (CPU-heavy `/books/{slug}/search`) | P2 | Guest | B9 Abuse | Unauthenticated HTTP client | `HEAD /api/v1/books/a-christmas-carol/search?q=a` | `X-RateLimit-*` headers & `429` throttle | Zero `X-RateLimit-*` headers | Live header dump | `laravel/bootstrap/app.php` (missing `throttleApi()`) | Add `throttle:60,1` on public catalog APIs and `throttle:20,1` on `/books/{slug}/search` |
| `C2-GUEST-004` | `https://www.vynixcore.top/` returns `200 OK` without canonical `301` redirect to apex | P2 | Guest | B10 SEO/TLS | `curl -sI https://www.vynixcore.top/` | Inspect status code | `301 → https://vynixcore.top/` | `200 OK` duplicate host | Live header dump | `public/.htaccess` / cPanel host config | Add `RewriteCond %{HTTP_HOST} ^www\.` → `301 https://vynixcore.top/$1` |
| `C2-GUEST-005` | Fingerprinted JS bundles lack `Cache-Control` & cold `/` transfer is `1,159 KB` (`>1 MB`) | P2 | Guest | B10 Perf | Inspect headers on `/build/assets/*.js` & cold `/` | Load `/` with empty cache | `public, max-age=31536000, immutable` on `/build/assets/*`; `<1 MB` | JS has **no `Cache-Control`**, CSS/fonts/covers only 7d; 6 covers `106–171 KB`; `/` = `1,159 KB` | Live header dump + browser subagent | `laravel/public/.htaccess` (`mod_expires`/`Header`) & cover compression | Add 1-year immutable header for `build/assets/*`; re-compress covers >80 KB |
| `C2-GUEST-006` | Untranslated English pagination on `/bn/books` (`« Previous Next »`, `Showing 1 to 12 of 184 results`) | P3 | Guest, Reader | B8 i18n | Visit `/bn` then `/books` | Scroll to pagination bar | Bengali pagination & numerals | English text + ASCII digits | Browser audit | `laravel/resources/views/vendor/pagination/` missing BN | Publish & translate pagination Blade views using `BnNumeral::convert()` |
| `C2-GUEST-007` | `/bn/nonexistent-404-test` shows ASCII `2026` in footer & `লার্নভাউ` title; `/search` shows `"1 books found"` | P3 | Guest | B8 i18n | Visit `/bn/nonexistent-404-test` & `/search?q=gitanjali` | Inspect footer & count label | `২০২৬` in BN footer; `"1 book found"` | ASCII `2026`; `"1 books found"` | `b8-404-bn-1440x900-ascii-year.png` | `errors/404.blade.php:228`, `catalog/browse.blade.php` | Wrap `date('Y')` in `BnNumeral::convert()`; use `trans_choice()` |
| `C2-GUEST-008` | `/sitemap.xml` serves `no-cache, private` & omits `/blog`, `/royalty-policy`, `/publishing-guide`; minor `robots.txt` gaps | P3 | Guest | B10 SEO | Fetch `/sitemap.xml` & `/robots.txt` | Check headers & `<loc>` URLs | `public, max-age=3600` + blog/guide URLs; disallow `/search`, `/login`, `/en/my-library` | `no-cache, private`; blog/guides missing | Live sitemap & robots capture | `SitemapController.php`, `sitemap.blade.php`, `public/robots.txt` | Add cache header, include blog/guide URLs, add localized private Disallows |
| `C2-GUEST-009` | Mixed contact email domains (`support@vynixcore.top` vs `copyright@learnvow.com`) | P3 | Guest | B10 Legal | Inspect `/about`, `/contact`, `/legal/copyright` | Compare emails | Consistent single live domain | Both domains appear | Live HTML grep | `LegalAndSeoController.php:56,509` | Standardize on active live domain email |
| `C2-GUEST-010` | `360px` card clipping (`Girish Chandra Ghos\|`), badge overlap on scanned covers, blank-stamp `Gitanjali` cover | P3 | Guest | B8 UX | View `/bn` & `/en/books/gitanjali` at `360×800` | Inspect card text & covers | Clean wrapping, legible covers | Clipped author name; badge covers title text | `b8-home-bn-360x800-clipping.png`, `b8-book-gitanjali-360x800.png` | `components/book-card.blade.php` + cover assets | Use clean `truncate`/wrap, move badge below or add backdrop, replace `Gitanjali` cover |
