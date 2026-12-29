# LearnVow Test Cycle-02 — Author Role Report

> **Role:** `author` (add-on role on Reader account) | **Studio:** `/author/*` (13 routes) + `/become-author` + 15 API endpoints  
> **Live Account:** `author@learnvow.test` (still **unapproved** on live → `403` on all 13 `/author/*` routes, `AUTH-QA-1` STILL-OPEN!) | **Local Verification:** `AuthorQaCycleOneTest` + `c2-bug-proofs.json`  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (2 **P0** money bugs + live `AUTH-QA-1` blocker + post-approval edit/asset bypass + review-reply PII leak)

---

## 1. Executive Summary

- **Live RBAC Boundary:** **100% PASS** — unapproved `author@learnvow.test` received **`403` on all 13 `/author/*`, `/admin/*`, and `/print-partner/*` URLs** (`live-rbac-matrix.csv`).
- **Live Blocker (`AUTH-QA-1`):** Neither `author@learnvow.test` nor `qa.author@vynixcore.top` (login rejected) provides an Approved Author session on live, so live UI walkthrough of the 13 Studio screens remains **BLOCKED** pending approval of `author@learnvow.test` in `/admin/authors`. All 13 Studio screens & 15 API endpoints were verified via `AuthorQaCycleOneTest` (passed in `281/281` suite) + `c2-bug-proofs.json`.
- **Critical Author-Flow Bugs Proven:**
  1. **`P0` Self-Gift Royalty Bypass** (`BillingService.php:195,742`): Author gifted & redeemed own ৳150 book → earned **`12000` poisha (`৳120`)**!
  2. **`P0` Partial Payout Double-Dip** (`AuthorEarningService.php:343-358`): `৳500` payout against `৳600` earning leaves **`৳600` still `available`**!
  3. **`P0` Subscription Pool Hijack** (`AuthorEarningService.php:111-125`): Free reader's inflated `reading_seconds` captures **100% (`7920/7920` poisha)** of the pool!
  4. **`P1` Post-Approval Live Edits & Asset Replacement Without Re-Review** (`AuthorStudioService.php:216`, `PresignedUploadService.php:163`).
  5. **`P1` Reviewer PII Leak on API `POST /api/v1/reviews/{id}/reply`** (`ReviewService.php:145`).

---

## 2. Role Coverage Table (`AUTHOR-003` — All 15 Author Prototype Screens)

| Route / Screen | Proto # | Test ID | Result | Evidence |
|---|---|---|---|---|
| `/become-author` (`LV-051`) | `#91` | `B1-AUTHOR-001` | PASS | Live `200`; NID required hint & bKash HTML5 pattern in `0bd0324` |
| `/author/dashboard` (`LV-052`) | `#83` | `B0-AUTHOR-002`, `B1-AUTHOR-003` | BLOCKED (Live) / PASS (Local) | Live `author@learnvow.test` unapproved (`403`); Pest `200` |
| `/author/books` (`LV-053`) | `#92` | `B1-AUTHOR-004` | BLOCKED (Live) / PASS (Local) | Missing self-unpublish toggle vs Proto `#85` |
| `/author/books/create` & `/{book}/edit` (`LV-054`) | `#84`, `#85`, `#86` | `B1-AUTHOR-005/006`, `B3-CONTENT-010` | **FAIL (P1)** | Live edit of `published` book skips re-review; partial `saveBook` resets `bd_pod`/`print_pdf`! |
| `POST /author/books/{book}/submit` | `#84` | `B1-AUTHOR-007`, `B3-CONTENT-006` | **FAIL (P1)** | API omits `accept_author_contract` check (`AuthorStudioService.php:184`) |
| `/author/audio` (`LV-055`) | `#87` | `B1-AUTHOR-014` | BLOCKED (Live) / PASS (Local) | Zero raw `audio_path` exposed; `AudiobookController:129` buffers full MP3 in RAM |
| `/author/analytics` (`LV-056`) | `#93` | `B1-AUTHOR-008` | BLOCKED (Live) / PASS (Local) | Pest `200` |
| `/author/reviews` (`LV-057`) | `#94` | `B1-AUTHOR-009`, `B9-SEC-025` | **FAIL (P1)** | API `POST /api/v1/reviews/{id}/reply` leaks reviewer **`email` & `phone`**! |
| `/author/earnings` (`LV-058`) | `#89` | `B1-AUTHOR-010` | BLOCKED (Live) / PASS (Local) | Exact integer poisha ledger |
| `/author/pool` (`LV-102`) | `#90` | `B1-AUTHOR-011`, `B5-PRICE-022` | **FAIL (P0)** | Pool hijackable by unentitled Free reader (`100.00%` share proven) |
| `/author/payouts` & `/{id}/statement` (`LV-059`) | `#89` | `B1-AUTHOR-012`, `B5-PRICE-020/021` | **FAIL (P0)** | Partial payout double-dip confirmed (`c2-bug-proofs.json`) |
| `/author/promotions` (`LV-060`) | `#88` | `B1-AUTHOR-013`, `B4-MERCH-003` | WARN | Promo price missing on `book-card.blade.php:13` & API; no `after:starts_at` controller check; `90%` max vs Proto `50%` |
| `/author/print-copies` (`LV-103`) | `#97` | `B1-AUTHOR-015` | PASS | Zero buyer PII selected (`dcb87ec`) |
| `/author/settings` & `/bkash` (`LV-061`) | `#95` | `B0-AUTHOR-003`, `B1-AUTHOR-016` | WARN | Masked bKash + confirm + audit log; regex rejects `+8801...` & EN error string |
| `/author/tax-kyc` (`LV-062`) | `#96` | `B1-AUTHOR-017` | PASS (Local) | Masked NID |
| `/api/v1/author/*` (15 endpoints) | — | `B1-AUTHOR-019` | **FAIL (P1)** | Contract bypass, no price max cap, unverified presigned confirm |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-AUTH-001` | Self-gift royalty bypass lets Author earn 80% royalty on own book | **P0** | Author | Pair 7 / B5 | Author owns published ৳150 book | Author calls `createGiftOrder($authorUser, $ownBook)` → pays → redeems gift code | Blocked (Edge Case #4: cannot buy/gift own book) | Order created, `author_royalty_poisha = 12000` (`৳120`) credited! | `c2-bug-proofs.json` `P0_SELF_GIFT_ROYALTY_BYPASS` | `laravel/app/Services/BillingService.php:195-204,742-796` | Block `$book->author?->user_id === $sender->id` in `createGiftOrder()` and `$gift->sender_user_id === $recipient->id` in `redeemGiftCode()` |
| `C2-AUTH-002` | Partial payout double-dip (see `C2-SUPER-001`) | **P0** | Author, Super Admin | GP Step 6 | `৳600` earning | Request & mark paid `৳500` | `৳100` remaining | `৳600` still `available` | `c2-bug-proofs.json` `P0_PARTIAL_PAYOUT_DOUBLE_DIP` | `laravel/app/Services/AuthorEarningService.php:343-358` | Track partial payout allocations cleanly |
| `C2-AUTH-003` | Published books & assets editable without re-review (including `is_preorder` future date!) | P1 | Author, Admin, Reader | B3 Lifecycle | Author has `published` book | Call `saveBook()` changing `price_bdt` `15000→20000` (or replace EPUB/cover) | Re-enters `in_review` (or restricted allowlist + audit log) | `status_after_edit: 'published'`, `price_after_edit: 20000` immediately live! | `c2-bug-proofs.json` `P1_POST_APPROVAL_EDIT_NO_REREVIEW` | `AuthorStudioService.php:216-222`, `PresignedUploadService.php:163-267` | Force `status='in_review'` on substantive edits/asset replacements on published books; write `audit_logs` |
| `C2-AUTH-004` | API `POST /api/v1/reviews/{id}/reply` leaks reviewer `email` & `phone` to Author | P1 | Author, Reader | Pair 7 / B9 PII | Reader posts review | Author calls `POST /api/v1/reviews/{id}/reply` | Returns reviewer `id, name` only | `review_reply_exposes_email: true`, `review_reply_exposes_phone: true` | `c2-bug-proofs.json` `P1_API_PII_LEAKS` | `laravel/app/Services/ReviewService.php:145`, `EngagementController.php:185` | Project `user:id,name` or use API Resource; never serialize raw `User` |
| `C2-AUTH-005` | `PresignedUploadService::confirmUploadedAsset()` lacks R2 existence, magic-byte & real-byte SHA-256 checks | P1 | Author | B3 Upload | Author presigns upload | Call `confirm-upload` without PUTting bytes (or PUTting spoofed bytes) | Rejected if object missing / invalid magic bytes | Creates active `BookFile` with fake checksum `sha256($key.'\|'.$size)` | `PresignedUploadService.php:184-205` | `laravel/app/Services/PresignedUploadService.php:184-205` | Verify `Storage::disk('r2')->exists()`, inspect real file magic bytes, compute real SHA-256 |
| `C2-AUTH-006` | `accept_author_contract` bypassed on API submit + zero Author notifications on approve/reject | P1 | Author, Admin | B3 Lifecycle | Author submits book via API; Admin approves/rejects | Inspect `AuthorStudioService::saveBook()`, `submitForReview()`, `approveBook()`, `rejectBook()` | Contract explicitly required; Author notified with exact reason on reject/approve | API auto-stamps contract without consent; only Followers notified on publish (never Author!) | `AuthorStudioService.php:184-191,232-375` | `laravel/app/Services/AuthorStudioService.php:184-375` | Enforce `accepted` contract rule in API & web; notify `$book->author->user` on approve & reject |
| `C2-AUTH-007` | Live `author@learnvow.test` is unapproved (`AUTH-QA-1` QA blocker) | P1 | Author | Live QA | Log in as `author@learnvow.test` | Visit `/author/dashboard` | `200` Studio access | **`403`** on all 13 `/author/*` routes | `live-rbac-matrix.csv` | Live DB state (`authors.status != 'approved'`) | Approve `author@learnvow.test` in `/admin/authors` (or provision approved `[TEST]` author) |
| `C2-AUTH-008` | Partial `saveBook()` update resets omitted `bd_pod`/`intl_pod`/`print_pdf` flags to `false` | P2 | Author | B3 Lifecycle | Book has `bd_pod=true, print_pdf=true` | Call `saveBook()` updating only `title` & `price_bdt` | Unspecified print flags preserved | Reset to `false`! (Reproduced directly during `verify_c2_bugs.php` run!) | `verify_c2_bugs.php` line 174 `AuthorizationException` | `laravel/app/Services/AuthorStudioService.php:167-170` | Use `array_key_exists('bd_pod', $data)` before overwriting flags on existing `$book` |
| `C2-AUTH-009` | `updateBkash` regex inconsistency (`+8801...` rejected) + hardcoded EN error + `AudiobookController` 200MB RAM buffering | P2 | Author, Reader | B1 Author / B8 Perf | Submit `+8801711223344` on `/author/settings/bkash` | Save bKash number | Consistent BD phone normalization across app | Rejected with hardcoded English message; MP3 Range loads full file into PHP memory | `AuthorStudioWebController.php:206-209`, `AudiobookController.php:129` | Same | Normalize via `PhoneNormalizer`; stream audio ranges via fopen/readStream |
| `C2-AUTH-010` | `AuthorPromotion` missing `after:starts_at` check at controller & allows `90%` vs Proto `50%` guardrail | P3 | Author | B4 Merch | Submit promo with `discount=90%` | `POST /author/promotions` | Aligned with prototype rule (`max 50%`, `min ৳20`, `max 14d`) | Allows up to `90%` | `AuthorStudioService.php:466`, `AuthorStudioWebController.php:379` | Same | Confirm business rule with owner & enforce `after:starts_at` |
