# Guest Role Security / Functionality / UI Audit

- **Date:** 2026-12-23
- **Role audited:** `guest` (implicit, no login) — the last of the 7 launch roles to be audited.
- **Scope:** every guest-reachable route in `routes/web.php` and `routes/api.php`, the entitlement
  chain (`EntitlementService` → `ReaderService` → controllers), guest UI (layout, book detail,
  browse, reader), and the SEO/GEO surface.
- **Spec reference:** `docs/03-roles-and-permissions.md` §1 — a Guest *can* browse, search, read
  free sample pages, see prices, register/login; *cannot* buy, read a full paid book, bookmark,
  save progress, publish, or see any dashboard.
- **Tests:** `laravel/tests/Feature/GuestRoleAuditTest.php` (21 tests, 71 assertions) plus three
  paid-book counterparts added to `PdfReaderStreamingTest.php`. Full suite: **225 passed, 0 failed**.
- **Environment:** isolated QA server (`http://127.0.0.1:8123`, throwaway SQLite DB at
  `scratch/guest_qa.sqlite`, deleted afterwards) — zero production access, zero real payments,
  payouts, SMS sends or emails triggered.
- **Viewports checked:** `375×812` (cheap Android) and `1280×800`, in both `en` and `bn`.
- **Browser automation:** headless Chrome 160 driven over the DevTools Protocol in a throwaway
  browser context and user-data-dir. The user's own Chrome profile was never attached to.

## Severity summary

| # | Severity | Area | Status |
|---|---|---|---|
| 1 | **Critical** | Guest could download any paid fixed-layout (PDF) book in full | Fixed |
| 2 | High | Signed URLs acted as bearer tokens for another user's entitlement | Fixed |
| 3 | High | Anonymous catalog pages were shared-cacheable *with* their `Set-Cookie` | Fixed |
| 4 | Medium | Guest CTAs dropped the Bengali locale and lost the return target | Fixed |
| 5 | Medium | Footer/nav links sent Guests to auth-only routes and a hard 403 | Fixed |
| 6 | Medium | Reader bookmark/highlight silently redirected Guests to an English `/login` | Fixed |
| 7 | Medium | `is_public_domain` ignored → DRM-free books got copy-disabled chrome | Fixed |
| 8 | Low | `Book` JSON-LD advertised a different price than the page | Fixed |
| 9 | Low | OG image fell back to `favicon.ico` (unshareable on WhatsApp/Facebook) | Fixed |
| 10 | Low | `hreflang` emitted two languages pointing at one URL | Fixed |
| 11 | Low | `robots.txt` left 20 private paths crawlable, incl. `/author/` | Fixed |
| 12 | Low | `/offline-library` served an empty shell to Guests | Fixed |
| 13 | — | Guest-reachable API endpoints have no rate limiter | **Deferred** (owner decision) |

---

## 1. Critical — full paid PDF downloadable by any anonymous visitor

`app/Http/Controllers/Api/V1/ReaderChapterController.php` — `pdfMeta()` + `streamPdf()`.

`GET /api/v1/books/{paid-slug}/pdf` required no auth. `resolve(null, $paidBook)` returns
`sample` (not `none`), so the only guard passed and it returned a 15-minute signed URL with
`uid=0` and `sample_only: true`. Fetching that URL hit `streamPdf()`, where `$expectedUid === 0`
short-circuited the user-mismatch check, `$access !== ACCESS_NONE` passed, and **the entire PDF
was streamed** with HTTP Range support. `sample_only` was never consulted — no entitlement
check, no device check.

Every test in `PdfReaderStreamingTest.php` built its book with `is_free => true` and
`is_public_domain => true`, so the paid path had never been exercised.

**Fixed:** both methods now resolve the user as `$request->user('sanctum') ?? $request->user()`
and require `ACCESS_OWNED` or `ACCESS_PREMIUM`; anything less gets `403` with
`drm.errors.pdf_entitlement_required` (new EN/BN string). Free and public-domain books resolve
to `ACCESS_OWNED`, so they are unaffected. Both lookups now go through
`ReaderService::findReadableBook()`, so an unpublished slug 404s like a nonexistent one instead
of leaking its existence. The reader view shows the existing purchase panel
(`#reader-locked-panel`) instead of a viewer that can never load.

The guest preview story is unchanged: the server-rendered `sample_excerpt` plus `Book` JSON-LD
on `/books/{slug}` remains the public GEO asset.

**Side effect found and fixed:** both methods used `$request->user()` (the `web` guard) on routes
with no `auth:sanctum`, so a Flutter client authenticating with a Bearer token was treated as a
Guest and refused its own purchased PDF.

## 2. High — signed URLs were bearer tokens

`streamSigned()`, `AudiobookController::streamChapter()` and
`OfflineDownloadController::downloadSigned()` all did
`$targetUser = $user ?? ($uid > 0 ? User::query()->find($uid) : null)`.

The signature prevented forgery, but a signed URL copied from DevTools, a shared link, a proxy
log or a referrer granted that user's full paid content from any browser with no session for 15
minutes — and the device check then ran against the named user with the *requester's*
`X-Device-Id`, letting an outsider consume one of the owner's three device slots.

**Fixed:** all three now require the request to carry the named user's own session or Sanctum
token (`$uid !== 0 && $uid !== $user?->id → 403`). `uid=0` (guest sample) is unchanged.

## 3. High — anonymous pages cached publicly with their session cookie

`PublicCacheHeaders` set `Cache-Control: public, max-age=60` on every anonymous 200 GET in the
`public.cache:60` group. Laravel attaches `learnvow_session` and `XSRF-TOKEN` to those same
responses and the HTML carries `<meta name="csrf-token">`. A first-time visitor sends no
`Cookie` header, so `Vary: Cookie` does not separate them — a shared cache (Cloudflare is in
front of this stack) could store one visitor's `Set-Cookie` and CSRF token and replay them to
every other cookie-less visitor: session fixation plus cross-visitor CSRF-token reuse.

**Fixed:** the middleware now asks the *request* whether a session was started (`StartSession`
attaches its cookie further out in the pipeline, so the response headers are not yet populated
when this middleware runs) and downgrades to `private, max-age=60` whenever a cookie will ride
along. `Vary` is now merged rather than overwritten.

> **Trade-off the owner should know about:** because Laravel starts a session on every web
> request, this means catalog pages are now `private, max-age=60` in practice — browser-cached,
> not CDN-cached. Crawlability and SEO are unaffected (crawlers fetch the full HTML either way),
> and the Core Web Vitals budget test still passes. Restoring true CDN caching would require
> serving anonymous catalog pages without a session at all, which the CSRF-protected locale and
> numeral toggle forms in the layout currently prevent. Tracked as a follow-up, not a regression.

## 4–6. Guest funnel dead-ends

`WebAuthController::postLoginRedirect()` already calls `redirect()->intended()`, but
`url.intended` is only set when the `auth` middleware bounces a request — a plain
`<a href="/login">` set nothing, so a Guest clicking "Login to buy ৳150" landed on the home page.

**Fixed:**
- `showLogin()` now accepts `?redirect=` and stores it as the intended URL, validated to a
  same-site relative path (no absolute, no protocol-relative) and refusing to loop back into the
  auth flow itself.
- All five bare `route('login')` CTAs on the book page (`register_free`, `login_to_buy`,
  `start-premium`, `gift-book`, `order-print`) and the header/mobile login links now use one
  `$guestLoginUrl` = `/{locale}/login?redirect={current URI}`.
- "Publish" in the desktop nav and mobile drawer points Guests at the public
  `/{locale}/publishing-guide` instead of the auth-only `/become-author`.
- The footer "Author Studio" link is now shown only to approved authors — previously a Guest who
  clicked it logged in and then hit a hard `abort(403)` from `EnsureApprovedAuthor`, because a
  plain reader is not an approved author.
- The footer "Support Chat & Tickets" link is now `@auth` only; Guests already have Help/FAQ
  directly above it.
- Reader Bookmark/Highlight no longer run `window.location.href = '/login'`. They open a new
  in-place `#reader-signin-prompt` panel carrying the existing `reader.guest_sync_note` string
  and a locale-aware login link that returns to the same book. The buttons stay visible, as
  decided, so they still advertise the feature.
- `/offline-library` moved inside the `['auth', 'account.active']` group — it reads `user_books`
  and rendered an empty shell for Guests.

## 7. Medium — public-domain books treated as paid

`$isPaid = ! $book->is_free` in `reader/show.blade.php` and in `streamPdf()` ignored
`is_public_domain`, so a public-domain book got `select-none`, the "copying disabled" notice and
`no-store` headers — contradicting the locked rule that public-domain books are DRM-free by
design. Now `! $book->is_free && ! $book->is_public_domain`, matching
`ReaderService::streamChapter()`.

## 8–10. SEO defects on the Guest-facing book page

- `Book` JSON-LD `offers.price` used `$book->price_bdt` while the page displayed
  `effectivePricePoisha()` (promotion-aware) — structured data advertised a price the page did
  not show. Now uses `$effectivePoisha`.
- `ogImage` fell back to `url('/favicon.ico')` for a coverless book; WhatsApp and Facebook will
  not render an `.ico`. Now falls back to `/images/og-default.png`, which exists and is already
  the layout default.
- `hreflang` was emitted on every page, but `$isLocalePrefixedRoute` omitted locale-aware paths,
  so affected pages declared `hreflang="en"` and `hreflang="bn"` pointing at the *same* URL. The
  pair is now emitted only where `/en` and `/bn` are genuinely distinct URLs, and `faq` was added
  to the path list.

## 11. robots.txt

Verified after editing: the four answer crawlers (OAI-SearchBot, PerplexityBot, ClaudeBot,
Google-Extended) still carry `Allow: /`, and GPTBot/CCBot/Bytespider are still fully blocked.
Added 20 private paths to all five user-agent blocks — notably `/author/` (Author Studio, marked
noindex in routes but previously crawlable), plus `/orders/`, `/my-library`, `/library`,
`/support*`, `/print-orders`, `/print-pdfs/`, `/offline-library`, `/gifts/`, `/notifications`,
`/wishlist`, `/collections`, `/reading-stats`, `/vocabulary`, `/referrals`, `/subscription`,
`/become-author`, `/reports/create`.

## 13. Deferred — no rate limiter on guest-reachable API endpoints

`throttleApi()` is never called in `bootstrap/app.php`, and `/api/v1/books`, `/search`,
`/categories`, `/authors/{slug}`, `/dictionary`, `/books/{slug}/chapters` and
`/books/{slug}/search` carry no `throttle:` middleware. The in-book search is the worst case: it
runs `strip_tags()` over every sample chapter on each anonymous call. **The owner chose to defer
this on 2026-12-23**; recorded in `LAUNCH-CHECKLIST.md` as a pre-launch item.

---

## Browser pass (headless Chrome, 375px & 1280px, EN & BN)

| Screen | Viewport | Overflow | Console errors | Failed requests | Screenshot |
|---|---|---|---|---|---|
| Home BN | 375×812 | 0px | none | none | `screenshots/guest/guest-home-bn-375.png` |
| Home BN | 1280×800 | 0px | none | none | `screenshots/guest/guest-home-bn-1280.png` |
| Home EN | 1280×800 | 0px | none | none | `screenshots/guest/guest-home-en-1280.png` |
| Book detail (paid) BN | 375×812 | 0px | none | none | `screenshots/guest/guest-book-paid-bn-375.png` |
| Book detail (paid) BN | 1280×800 | 0px | none | none | `screenshots/guest/guest-book-paid-bn-1280.png` |
| Book detail (paid) EN | 1280×800 | 0px | none | none | `screenshots/guest/guest-book-paid-en-1280.png` |
| Browse BN | 375×812 | 0px | none | none | `screenshots/guest/guest-browse-bn-375.png` |
| Login BN (with return target) | 375×812 | 0px | none | none | `screenshots/guest/guest-login-bn-375.png` |
| Reader BN — Guest taps Bookmark | 375×812 | 0px | none | none | `screenshots/guest/guest-reader-signin-prompt-bn-375.png` |

Checks run in-page on every screen: zero horizontal overflow, correct `<html lang>`, exactly one
`<h1>`, no unlabelled form inputs, and no raw translation keys leaking into visible text — all
clean on all nine.

**Interaction test of the new code path:** as a Guest, clicking Bookmark (`#btn-save-bookmark`)
in the reader now reveals `#reader-signin-prompt` in place —
"সব ডিভাইসে পড়ার জায়গা, বুকমার্ক ও হাইলাইট সেভ করতে লগইন করুন।" with a
"লগইন / ফ্রি শুরু করুন" button linking to
`/bn/login?redirect=%2Freader%2Fan-afternoon-in-dhaka` — and `location.pathname` is unchanged,
confirming the old silent `window.location.href = '/login'` jump is gone. Zero console errors.

### Open minor finding — not fixed, needs a design call

On the book detail page, two badge-row links use `min-h-9` (36px): the **License & Copyright**
badge and the **series** badge. `AGENTS.md` requires 48dp tap targets. Every other interactive
control on the Guest screens measures ≥ 44px (verified at 375px: zero sub-44px buttons or
CTA links on the home page, this badge the only one on the book page). Raising just these two to
`min-h-11` would make them taller than the non-interactive `px-3 py-1` badges beside them, so the
whole badge row needs a consistent height instead. **Owner decision — left as-is.**

## Verified correct — no change needed

- `EntitlementService::resolve()` guest path: unpublished → `none`, free/public-domain →
  `owned`, paid → `sample`; the blocked-status check reads status fresh from the DB.
- EPUB chapter streaming enforces the `max_sample_chapter` boundary for Guests; audiobook
  streaming does too; in-book search is limited to sample chapters.
- `downloadFree` is gated by `WatermarkService::buildFreeEpubBinary`, which throws unless
  `is_free || is_public_domain`.
- No `{!! !!}` with user input in any guest-visible view; `BookFile` has `$hidden`;
  `AuthorResource` omits KYC/payout fields; `ReviewResource` exposes only a display name.
- `SetLocale` resolves locale by URL → user preference → cookie → `Accept-Language` → `en`, and
  never by IP.
- `LocaleController` already guarded its redirect against open-redirect.
- JSON-LD coverage: `Organization` + `WebSite` site-wide, `Book` + `BreadcrumbList` on book
  pages, `Person` + `ItemList` on author pages, `ItemList` on categories, `FAQPage` on `/help`.
