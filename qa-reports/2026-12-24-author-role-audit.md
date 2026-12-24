# Author role audit — 2026-12-24

Scope: the `author` add-on role on the web app and `/api/v1/author/*` — features against
`docs/03-roles-and-permissions.md`, UI against Quiet Daylight, and security. Checked as an
approved author, as a pending applicant, and as a second author trying to reach the first's data.

## Headline

**No authorization holes.** Every "Cannot" in the roles doc is enforced server-side, and the
enforcement is in the service layer rather than the controllers, so it holds on the web and API
routes alike. Two genuine issues were found and fixed, both smaller than the reader audit's: one
privacy hardening and two 40px tap targets.

## Fixed

### 1. Print copies loaded the buyer's name, phone and address

The roles doc: an author "cannot see readers' personal data".

`AuthorStudioWebController::printCopies()` loaded whole `PrintOrder` models — a table that
carries `shipping_name`, `shipping_phone`, `shipping_address` and `shipping_city` — and passed
them to the view. The view renders only book, quantity, status and date, so **nothing leaked to
the page**; this was a loaded gun, not a discharged one. But the privacy rule was holding by the
view's restraint rather than by anything structural: one `@dump`, or one new column added to that
table in the template, and a reader's home address would be on an author's screen.

Now selected column by column — `id`, `book_id`, `quantity`, `status`, `created_at`. The address
is never loaded, so it cannot be rendered. It belongs to Admin and the print partner.

### 2. Two 40px tap targets, one of them on all thirteen screens

The design calls for 48dp on mobile. Two controls were `min-h-10`:

- `author/_nav.blade.php` — the switch back to the reader library. It is a shared partial, so
  this one control was 40px on **every** Author Studio screen.
- `author/reviews.blade.php` — the "post reply" submit button, a primary action.

Both raised to `min-h-12`. No other author view had a 40px target, and the only unsized
interactive element is a `rows="2"` textarea, which is naturally taller than 48px.

## Checked and clean

- **Cross-author isolation** — author A cannot read, edit, submit, promote or cancel anything
  belonging to author B, cannot see B's earnings, and cannot download B's payout statement. The
  guard is in `AuthorStudioService` (`saveBook`, `submitForReview`, `createPromotion`,
  `cancelPromotion`) plus `Gate::authorize` on statements, so it is reached from both clients.
- **Cannot self-publish** — `saveBook` only ever writes `draft` or `in_review`, with an explicit
  "never allow author to elevate status directly to published" guard, and `validateBookForm` has
  an allowlist that does not include `status` or `published_at`. Two independent layers.
- **Cannot change the 80% share** — `updateSettings` builds its update from three named fields;
  `revenue_share_pct` and `status` are in `$fillable` for Admin's sake but are never passed from
  an author request. On application the share comes from `config('learnvow.money.author_share_pct')`,
  not the payload. `AuthorPolicy::updateRevenueShare` is Super Admin only.
- **Cannot self-approve** — an application is forced to `status => pending` with `approved_by`
  and `approved_at` nulled, and the `author` role is attached only on the approval path. Better
  than the doc requires: `AuthorPolicy::approve` stops an **Admin** from approving their own
  author application unless they are Super Admin, so the separation of duties survives an Admin
  who is also an author.
- **Add-on role, not a separate account** — a pending applicant is refused the studio but keeps
  the library and wallet, and an approved author still reads as a reader. Approval attaches
  `author` to the same account and preserves `reader`.
- **Route surface** — 40 Author Studio routes, 38 behind `auth` + `EnsureApprovedAuthor`. The
  two without the approved-author gate are the application endpoints themselves, which a
  not-yet-approved reader must be able to reach; both are behind `auth`. The middleware rejects
  blocked, pending, rejected and suspended authors, not just non-authors. Public author routes
  are the catalogue pages and the locale redirects.
- **Reader data elsewhere** — reviews load `user:id,name` only, a display name already public on
  the book page. The subscription reading ledger is aggregate seconds scoped to the author, with
  the book relation restricted to safe columns. No per-reader behaviour is exposed.
- **Money** — already covered exhaustively by `AuthorStudioTest`: 80% of net against
  `order_items`, sales isolation, the subscription pool rule, the ৳500 payout minimum, approval
  and mark-paid restricted to Super Admin. `AuthorPolicy::viewEarnings` grants an author their own
  figures and Super Admin everyone's — Admin is excluded, which matches the Admin "Cannot" list.

## Verification

`tests/Feature/AuthorRoleAuditTest.php`, 10 tests; full suite 262 passing.

Each test was confirmed to fail with the code deliberately broken: the cross-author guards
removed, the payout `Gate::authorize` dropped, buyer PII printed into the print-copies table, and
both tap targets reverted to 40px. One first attempt did **not** catch its regression — the
self-publish test still passed when `saveBook` was made to honour a request `status`, because
`validateBookForm` strips the field upstream. The verification was redone by widening the
validation allowlist as well, which the test does catch. The PII test now also asserts that the
shipping columns are absent from the loaded model, so it guards the structural fix and not just
the current template.
