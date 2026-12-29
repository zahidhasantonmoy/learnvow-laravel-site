# LearnVow Cycle-02 — Fix Prompt Pack: AUTHOR

```text
Fix every Cycle-02 Author defect below (write Pest regression tests for each):

1. [P0 — C2-AUTH-001] Self-Gift Royalty Bypass
   - Repro: Author calls `BillingService::createGiftOrder($authorUser, $ownBook)` -> pays -> redeems gift code -> earns ৳120 (12000 poisha) royalty on own ৳150 book.
   - Root cause: laravel/app/Services/BillingService.php:195-204 & 742-796.
   - Fix: Reject self-gifts (`$book->author?->user_id === $sender->id`) in `createGiftOrder()` and self-redemption (`$gift->sender_user_id === $recipient->id`) in `redeemGiftCode()`.

2. [P0 — C2-AUTH-002] Partial Payout Double-Dip (shared with `C2-SUPER-001`)
   - Root cause: laravel/app/Services/AuthorEarningService.php:343-358.
   - Fix: Track partial payout allocations atomically inside DB transaction with `lockForUpdate()`.

3. [P1 — C2-AUTH-003] Post-Approval Live Edits & Asset Replacement Skip Re-Review
   - Repro: Author calls `saveBook()` changing `price_bdt` or title or `is_preorder`+future `release_at` (or replaces EPUB/cover via presign/confirm) on a `published` book -> status remains `published` silently!
   - Root cause: laravel/app/Services/AuthorStudioService.php:216-222 and laravel/app/Services/PresignedUploadService.php:163-267.
   - Fix: Either transition substantive metadata/price/file/preorder edits on `published` books back to `in_review` (keeping buyers' access intact) with an `audit_logs` entry, OR disallow live `is_preorder` flipping on published books + audit every price edit.

4. [P1 — C2-AUTH-004] API `POST /api/v1/reviews/{id}/reply` Leaks Reviewer Email & Phone
   - Root cause: laravel/app/Services/ReviewService.php:145 returns `$review->fresh(['user', 'book'])`; `EngagementController.php:185` returns raw JSON.
   - Fix: Load `user:id,name` or return a Review API Resource projecting only `['id', 'name']` for reviewer.

5. [P1 — C2-AUTH-005] `PresignedUploadService::confirmUploadedAsset()` Missing R2 Existence, Magic-Byte & Real SHA-256
   - Root cause: laravel/app/Services/PresignedUploadService.php:184-205 creates `BookFile` rows without verifying object exists on R2, checks only client-declared MIME, and sets checksum to `sha256($key.'|'.$sizeBytes)`.
   - Fix: Verify `Storage::disk('r2')->exists($key)`, inspect real header/magic bytes (`%PDF-`, ZIP/EPUB `mimetype`, JPEG/PNG/WebP, MP3/MP4), and hash real object bytes (or R2 ETag/stream hash).

6. [P1 — C2-AUTH-006] API Contract Acceptance Bypass + Zero Author Approve/Reject Notifications
   - Root cause: laravel/app/Services/AuthorStudioService.php:184-191 skips contract validation if `accept_author_contract` key is omitted (as in API); `approveBook()` (283-336) and `rejectBook()` (338-375) never notify `$book->author->user`.
   - Fix: Require explicit `accept_author_contract: true` in API & web submit validation (unless already accepted on record); dispatch `LearnVowNotification` to `$book->author->user` on both approve and reject (including exact `rejection_reason`).

7. [P1 — C2-AUTH-007 / AUTH-QA-1] Live QA Blocker: Approve `author@learnvow.test`
   - Fix: Approve `author@learnvow.test` in live `/admin/authors` (or provision a dedicated approved `[TEST]` author) so all 13 live `/author/*` screens and Golden Path Step 1 can be executed live.

8. [P2 — C2-AUTH-008] Partial `saveBook()` Resets Omitted Print Flags to `false`
   - Root cause: laravel/app/Services/AuthorStudioService.php:167-170 unconditionally assigns `(bool) ($data['bd_pod'] ?? false)`, etc.
   - Fix: When `$book !== null`, only update `bd_pod`/`intl_pod`/`print_pdf` when `array_key_exists($key, $data)` is true.

9. [P2 — C2-AUTH-009] `updateBkash` Phone Normalization + `AudiobookController` 200 MB RAM Buffer
   - Root cause: AuthorStudioWebController.php:206-209 rejects `+8801...` with hardcoded EN message; AudiobookController.php:129 reads entire audio file into memory via `get()`.
   - Fix: Normalize with `PhoneNormalizer`, localize validation error in `lang/{en,bn}/author.php`, and stream HTTP Range responses with `readStream()`/`fpassthru()` instead of loading whole file into RAM.

10. [P3 — C2-AUTH-010] `AuthorPromotion` Validation & Card Rendering
    - Add `->after('starts_at')` on controller validation (`AuthorStudioWebController.php:379`), confirm `50%` vs `90%` max discount rule with owner, and render active promo discount price/badge on `components/book-card.blade.php:13` and `BookResource` API.
```
