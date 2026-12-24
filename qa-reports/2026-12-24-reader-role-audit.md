# Reader role audit — 2026-12-24

Scope: the `reader` role on the web app — features against `docs/03-roles-and-permissions.md`,
UI against Quiet Daylight, and security. Checked as a plain reader with no author or admin hat.

## Findings

### 1. A reader lost a book they had paid for — FIXED

`docs/03-roles-and-permissions.md`, edge case 5:

> A book is rejected / removed: readers who bought it keep access (they paid for it). New sales stop.

`EntitlementService::resolve()` answered the *status* question before the *ownership* question,
so the moment a book left `published` every buyer resolved to `none`:

| book status | buyer's entitlement, before | after |
| --- | --- | --- |
| `published` | `owned` | `owned` |
| `taken_down` | **`none`** | `owned` |
| `rejected` | **`none`** | `owned` |

`ReaderService::findReadableBook()` had the same gap, written out a second time: it let the
author and Admin past an unpublished book and forgot the buyer. The reader's library went on
listing the purchase and its Read button went on pointing at `/reader/{slug}`, which then
404'd — the page listing someone's purchase told them it did not exist.

A takedown here is the reversible moderation hide an Admin applies from a report, and Admin can
restore the book to `published`; it is not a destruction of the work.

Fixed by checking a direct entitlement — bought, gifted, or claimed while free — inside the
unpublished branch, and by having `findReadableBook()` ask `EntitlementService` instead of
repeating the rule. What deliberately did **not** change:

- Premium does not survive a takedown. Premium is access to the live catalogue, and a book
  pulled from the catalogue has left it. Only a direct entitlement is permanent.
- New sales still stop: `BookPolicy::buy()` requires `status === 'published'`, so checkout 404s
  for everyone while existing buyers keep reading.
- A banned or suspended account still loses everything, purchase included (edge case 7).

### 2. Reader touch targets were 40px, smallest where they matter most — FIXED

The design calls for 48dp tap targets on mobile-first screens. 37 controls were `min-h-10`
(40px). The worst were the reader's own chapter buttons at `min-h-10 sm:min-h-11` — 40px on a
phone, growing to 44px on a desktop that has a mouse, which is the rule upside down.

Raised to `min-h-12` / `min-w-12` (48px) across the reader surfaces: the reader toolbar and
chapter navigation, notebook, offline library, library, wishlist, collections, notifications,
book detail, clubs, FAQ, and the password-reveal buttons, which now match the 48px inputs they
sit inside. `min-h-12` was already in the compiled CSS, so no asset rebuild is required.

Left alone: two inline text links in the login form ("change phone", "forgot password") that sit
in a label row, where a 48px box would add visible vertical space for no touch benefit.

## Checked and clean

- **Ownership (IDOR)** — every reader-owned resource is scoped to the session user. Controllers
  stay thin and the services hold the guard: collections, highlights, quote cards, vocabulary,
  support tickets, licensed PDF downloads, notifications, devices. Orders go through
  `Gate::authorize`. No controller looks a user-owned model up by a request id.
- **`noindex`** — all 25 authenticated reader pages carry it, by meta tag or `X-Robots-Tag`;
  public catalogue pages correctly do not.
- **Mass assignment / XSS** — no `$request->all()` anywhere; every model declares `$fillable`;
  the only `{!! !!}` on user-adjacent data is `strip_tags`-filtered book text rendered into a
  server-side PDF, which no browser executes.
- **Rate limiting** — `auth`, `otp`, `otp-verify`, `payments`, `chapters`, `downloads` and
  `reader-session` limiters all exist and are applied to every content-serving route.
- **Entitlement re-validation** — resolved fresh per request: the account status is re-read from
  the database and subscriptions are re-checked against the live table, never from a cached plan
  string. Chapter streaming re-authorises per chapter and only ever emits 15-minute signed URLs.
- **i18n** — no leaked translation keys on any reader page in either locale.
- **Features** — every capability the roles doc grants a reader has a route behind it.

## Verification

`tests/Feature/ReaderRoleAuditTest.php`, 8 tests. Each was confirmed to fail with the fix
reverted and pass with it applied. Full suite: 252 passing.

Two earlier drafts of the tap-target test passed while the controls they were meant to protect
were still 40px — one scoped to `<main>`, which on the reader page is only the text surface, and
one that stripped `<footer>`, where the chapter buttons live. A third weakness was the
assertion itself: `expect()->not->toContain($needle, $message)` treats the message as a second
needle, so the negated assertion passed as soon as that message was absent. The test now scans
the whole document and asserts on `str_contains`.
