# LearnVow Test Cycle-02 — Master Summary & Production Launch Verdict

> **Mission Question:** *Is the LearnVow web platform (`https://vynixcore.top/`) complete and secure enough to launch publicly?*  
> **Cycle-02 Verdict:** ### **🔴 NO-GO**  
> **Date:** 2026-12-29 | **Live Commit:** `origin/main @ 0bd0324` (`105` commits ahead of prompt baseline `5f12419`; `8` unmerged commits on `fix/qa-2026-12-28 @ bce8281` NOT yet deployed!) | **Pest Suite:** `281 passed (4,089 assertions)`

---

## 1. Go / No-Go Gate Evaluation

| Gate Criterion | Required for GO | Cycle-02 Actual | Pass? |
|---|---|---| :---: |
| **P0 Bugs** | `0` | **`6` P0** (`C2-SUPER-001`, `C2-SUPER-002`/`B9-SEC-019`, `C2-AUTH-001`, `C2-SUP-001`/`C2-ADMIN-002`, `B9-SEC-027a` `livewire/livewire` Critical RCE, live `0` sellable catalog / `C2-GUEST-001` commercial blocker listed below) *(strict code P0 count = `5`)* | **FAIL** |
| **P1 Bugs** | `0` | **`25` P1** (money, security, PII, OTP, print/COD, support, live drift, backup config, 2FA, commercial blockers) | **FAIL** |
| **Security Pass Rate** | `≥ 95%` | **`52.6%`** (`20 PASS · 10 FAIL · 8 WARN · 2 BLOCKED`) | **FAIL** |
| **Golden Path (11-Step Money Chain)** | **`11 / 11`** | **`0 / 11` live** *(due to 0 paid books, unapproved `author@learnvow.test`, 0 assigned orders, `SUP-BUG-1`)*; **`5 / 11` full pass / `6 / 11` FAIL or BLOCKED** in isolated SQLite proof! | **FAIL** |
| **Critical Mobile + Desktop UX Journeys** | `100%` pass | `0` overflows (`28/28`), `0` broken images, `0` console errors — **but** BN pagination English, mixed EN+BN reader digits, `28×32` mobile PDF buttons, cold `/` `1,159 KB`, JS missing `Cache-Control`, `360px` clipping | **FAIL** |

### Explicit Blocking List (Must Be Zero Before Public Launch)
1. **Supply-Chain Critical RCE:** `composer audit` reported **55 unique advisories across 21 packages** — **1 CRITICAL (`livewire/livewire` RCE via paginated components)** and **15 HIGH** (incl. `spatie/laravel-medialibrary` arbitrary file read/delete, `symfony/http-foundation`, `eloquent-power-joins` SQLi, `egulias/email-validator` SMTP injection).
2. **P0 Money Corruption Bugs (3):**
   - `AuthorEarningService.php:343-358`: Partial author payout leaves full earning row `available` (double-dip: `৳600 − ৳500 → ৳600`!).
   - `ReaderSyncController.php:34` + `AuthorEarningService.php:111-125`: Unentitled Free reader hijacks **100%** of Subscription Author Pool with unbounded `reading_seconds`.
   - `BillingService.php:195,742`: Self-gift royalty bypass lets Author earn `৳120` royalty buying/redeeming own `৳150` book.
3. **P0 Support Crash (`SUP-BUG-1`):** `ViewSupportTicket.php:61` calls non-existent `replySupportTicket()` (HTTP `500` on every ticket view reply).
4. **Live Commercial Data & Deployment Drift Blockers:**
   - **`184 / 184` live books are free (`0` paid, `0` audiobooks, `0` POD, `0` Print-PDF).**
   - Live `/wallet` still shows placeholder merchant numbers **`01700-000000`**.
   - Live `author@learnvow.test` is unapproved (`403` on all 13 `/author/*` screens).
   - Live (`0bd0324`) is missing **8 commits** on `fix/qa-2026-12-28` (`bce8281`), leaving `ADM-SEC-1` (unmasked Admin bKash on `/admin/authors/1`) & `ADM-BUG-1` (`>100%` coupon) open live!
5. **P1 Security/Privacy/Money/Ops Bugs:**
   - 4 API PII leaks (`reviews/{id}/reply`, `clubs/moderate`, `gifts/redeem`, `referrals`) + internal escalation note leaked to Reader + Support access to `/admin/sms-broadcast` + private Reading Circle join/view bypass.
   - `reader.js:954` unsanitized `innerHTML` DOM XSS surface + PDF stream missing 3-device limit.
   - Shared global `otp-phone:unknown` DoS bucket on email verification + OTP cross-purpose replay (`phone_verify`→`auth`) + unverified signup referral farming + web password reset leaving Sanctum tokens active.
   - COD delivered print orders credit `৳0` Author royalty + Print Partner missing COD collection total + Bengali `"ঢাকা"` overcharged `৳110`.
   - Post-approval edits/asset replacement on published books skip re-review + `PresignedUploadService` skips R2 existence/magic bytes.
   - `PrintPdf` not revoked on refund + spent `wallet_topup` refund drives balance negative + dynamic `PlatformSetting` bypassed (`manual_fee_bps=250` → `0`) + abandoned coupon burn.
   - Optional (not mandatory) 2FA for Admin/Super Admin + `config/backup.php` (`your@example.com`, `'local'` monitor) + weak cPanel MySQL password (`0/100` in Dec 22 audit — unverified this run).

---

## 2. Bug Counts by Severity & Role (Unique Consolidated Findings)

| Role / Area | P0 | P1 | P2 | P3 | P4 | Total |
|---|---:|---:|---:|---:|---:|---:|
| **Guest** (`LearnVow_Report_Guest.md`) | 0 | 2 | 3 | 5 | 0 | **10** |
| **Reader** (`LearnVow_Report_Reader.md`) | 0 | 8 | 3 | 2 | 0 | **13** |
| **Author** (`LearnVow_Report_Author.md`) | 2 | 5 | 2 | 1 | 0 | **10** |
| **Print Partner** (`LearnVow_Report_PrintPartner.md`) | 0 | 3 | 2 | 2 | 0 | **7** |
| **Admin** (`LearnVow_Report_Admin.md`) | 1 | 5 | 4 | 2 | 0 | **12** |
| **Super Admin** (`LearnVow_Report_SuperAdmin.md`) | 2 | 4 | 3 | 1 | 0 | **10** |
| **Support** (`LearnVow_Report_Support.md`) | 1 | 4 | 3 | 2 | 0 | **10** |
| **Security Supply-Chain (`composer audit` / `npm audit`)** | 1 | 1 | 1 | 0 | 0 | **3** |
| **Raw Role-Report Rows (with shared cross-role bugs)** | **7** | **32** | **21** | **15** | **0** | **75** |
| **Deduplicated Unique Root Causes** | **5** | **25** | **18** | **14** | **0** | **62** |

*(Note: `P0` = `C2-SUPER-001`, `C2-SUPER-002`/`B9-SEC-019`, `C2-AUTH-001`, `C2-SUP-001`/`C2-ADMIN-002`, `B9-SEC-027a` `livewire/livewire` RCE.)*

---

## 3. Golden Path — 11-Step Money Chain (§8 Template)

| Step | Description | Precondition | Test ID | Result (Live / Local Proof) | Evidence |
|---:|---|---|---|---|---|
| 1 | Author publishes a book (`৳150`, `bd_pod`, `print_pdf`) | Approved author | `B1-AUTHOR-005..007` | **BLOCKED (Live)** / **FAIL (Local API contract bypass + live edit gap)** | `author@learnvow.test` `403` on live (`AUTH-QA-1`); `AuthorStudioService.php:184,216` |
| 2 | Book appears live in catalog | Admin approves | `B1-ADMIN-004`, `B3-CONTENT-009` | **BLOCKED (Live)** / **PASS (Local)** | `184/184` free on live; `CatalogCache` flushes via `BookObserver` locally |
| 3 | Reader purchases it (`৳150`) | Paid book live + verified Reader | `B5-PRICE-003` | **BLOCKED (Live)** / **PASS (Local)** | Live `paid=0` & placeholder `01700-000000`; integer poisha checkout passes locally |
| 4 | Admin verifies TrxID | Submitted manual payment | `B1-ADMIN-003`, `B5-PRICE-003` | **PASS (Local)** / **BLOCKED (Live)** | Unique TrxID + duplicate alert + audit log verified in `AdminQaCycleOneTest` |
| 5 | Book unlocked + 80% royalty (`৳120`) credited | Payment verified | `B5-PRICE-003` | **PASS (Local)** / **BLOCKED (Live)** | `15000 → 12000 author + 3000 platform` verified (`OrderItem::splitPoisha`) |
| 6 | Author payout (`≥৳500`) approved & recorded (SA only) | `≥৳500` earning | `B5-PRICE-020/021`, `B0-ADMIN-002` | **FAIL (P0 Partial Double-Dip)** | `ADMIN-002` PASS (`false`); **partial `৳500` on `৳600` leaves `৳600` available!** (`c2-bug-proofs.json`) |
| 7 | Reader buys Premium (`৳99`) & gets benefits | Verified Reader + Admin | `B5-PRICE-014/015` | **PASS (Local)** / **BLOCKED (Live)** | Trial + paid `9900` poisha verified; pool hijack bug (`C2-SUPER-002`) affects payouts |
| 8 | Print order created (`bd_pod` COD) & assigned to Partner | `bd_pod=true` book | `B7-PRINT-001/002` | **FAIL (P1 Bengali `"ঢাকা"` `৳110`)** | `Dhaka=6000`, **`ঢাকা=11000`** (`c2-bug-proofs.json`); live `0` POD books |
| 9 | Print Partner ships with tracking number | Assigned `bd_pod` order | `B7-PRINT-004` | **WARN (Blank tracking allowed)** | Forward-only chain passes; blank tracking/courier accepted on `shipped` |
| 10 | Order delivered (COD) & Reader sees final status | Shipped COD order | `B7-PRINT-005/006` | **FAIL (P1 `৳0` COD Royalty + Missing COD Amount)** | `order.status` stays `cod_confirmed`, **`cod_earning_created: false`**, Partner misses `total_poisha`! |
| 11 | Reader ticket → Support → Escalate → Admin → Resolved | Active ticket | `B7-SUPPORT-001..004` | **FAIL (P0 HTTP `500` + Leak + 0 Notifs)** | `ViewSupportTicket.php:61` undefined `replySupportTicket()`, `'in_progress'` crash, internal note leaked |

---

## 4. Cycle-01 Regression Table

| Cycle-01 ID | Original Issue | Status in Cycle-02 | Evidence |
|---|---|---|---|
| `GUEST-001` | Empty catalog (seeder never run) | **PARTIAL / STILL-OPEN** | `184` free books live, **0 paid/sellable** (`C2-GUEST-001`) |
| `GUEST-002` | Plain HTTP (no HTTPS redirect) | **FIXED** | `http://vynixcore.top/` → `301 https://vynixcore.top/` + TLS 1.3 + HSTS |
| `READER-001` | Device delete API `500` | **FIXED** | `ReaderAndGoldenPathQaTest` passed (`200` own / `403` other / `404` missing; numeric `id`) |
| `READER-002` | `/collections` `500` | **FIXED (partial)** | `/collections` `200`, **`/bn/collections` = `404`** live |
| `READER-013` | Club API PII leak | **STILL-OPEN (partial)** | `createClub`/`createPost` fixed, **`PATCH /clubs/{slug}/posts/{post}/moderate` still leaks `email`/`phone`** (+ `reviews/reply`, `gifts/redeem`, `referrals`) |
| `AUTHOR-003` | 8/15 Author screens missing route | **FIXED (code)** / **BLOCKED (live)** | All 13 `/author/*` routes exist & pass Pest; live `author@learnvow.test` unapproved (`AUTH-QA-1`) |
| `ADMIN-002` | Admin could approve Author payouts | **FIXED** | Live R/O + `Gate::forUser($admin)->allows('approve', $payout) === false` |
| `ADMIN-005` | Admin 2FA not enabled | **STILL-OPEN (optional)** | Optional TOTP works when enrolled, `isRequired: false` (`AdminPanelProvider.php:44`) |
| `SUPER-002` | Super Admin 2FA not enabled | **STILL-OPEN (optional)** | Same optional `isRequired: false` |
| `SUPPORT-001` | Support chat/tickets missing | **REGRESSED / FAIL (P0)** | Routes exist, **but `ViewSupportTicket.php:61` crashes HTTP `500`** (`SUP-BUG-1`) |
| `SUPPORT-002` | FAQ manager missing | **FIXED** | Dynamic EN/BN `/admin/faqs` → `/help` + `/faq` 301 verified |
| `SUPPORT-003` | Escalations missing | **FIXED (with leak)** | `/admin/escalations` exists; internal escalation note leaks to Reader (`C2-SUP-003`) |
| `PARTNER-001` | History & Profile missing | **FIXED** | Live `200` on `/print-partner/history` & `/profile` (`PP-BUG-1..3` unmerged in `2440a0e`) |
| `ADM-SEC-1` | Unmasked bKash on `/admin/authors/1` | **STILL-OPEN (Live Drift)** | Fixed in unmerged `a993abd`, **still unmasked live on `0bd0324`** (`has_unmasked_017=True`) |
| `ADM-BUG-1` | Coupon `>100%` accepted | **STILL-OPEN (Live Drift)** | Fixed in unmerged `4930f05`, not deployed live |
| `ADM-BUG-2` | Missing Delete on Categories/Pages/Banners | **STILL-OPEN** | Confirmed on both live & `fix/qa-2026-12-28` |

---

## 5. Sanitized Credentials Table (Zero Passwords Stored)

| Role | Live Account Email | Credential Source (Gitignored) | Live Login Result |
|---|---|---|---|
| **Guest** | *(none)* | — | Clean isolated context `guest-qa-cycle02` |
| **Reader** | `reader@learnvow.test` | `.credential/credential.txt` | **OK** (`200` `/`, 23/77 URLs `200`) |
| **Author** | `author@learnvow.test` | `.credential/credential.txt` | **OK** (`200` `/`, **unapproved** → `403` `/author/*`) |
| **Author (alt)** | `qa.author@vynixcore.top` | `qa-reports/2026-12-06/test-accounts-credentials.txt` | Login failed (stale Dec 6 cred) |
| **Print Partner** | `print.partner@learnvow.test` | `.credential/credential.txt` | **OK** (landed `/print-partner/assigned-print-orders`) |
| **Support** | `support@learnvow.test` | `.credential/credential.txt` | **OK** (8 Support screens `200`, 29 forbidden `403`) |
| **Admin** | `admin@learnvow.test` | `.credential/credential.txt` | **OK** (23 Admin/Support screens `200`, 16 SA routes `403`) |
| **Super Admin** | `monekostomathanosto@gmail.com` | `.credential/credential.txt` | **BLOCKED** (landed `/login` via `/login/email`; **did not retry** to avoid lockout) |
| **Mentioned in Prompt** | `testreader2@learnvow.com`, `testreader3@learnvow.com` | Not found in repo or git history | Not tested on live (unknown passwords) |

---

## 6. `[TEST]` Data Created & Cleanup Inventory

- **Live production mutations made during Cycle-02:** **ZERO (`0`)**! No real customer data touched, no accounts created on live, no fake orders/TrxIDs written to prod DB, no SMS or emails sent to real users. (All destructive/exploit PoCs ran exclusively on an isolated **in-memory SQLite** database, and temporary script files were immediately deleted from `laravel/`.)
- **Pre-existing leftover QA records still on live (from Dec 27–28 reports — owner cleanup recommended):**
  - `Category #7`, `Page #1`, `Banner #2` (inactive QA records)
  - `qa.reader.20261227@learnvow.test` + `[QA-TEST] QA Circle`, `SUP-20261227-P5QKQ`, `Report #1`
  - `qa.guest.20261227@learnvow.test`, `qa.author.20261228@learnvow.test`

---

## 7. Complete Deliverables & Coverage Proof Index

- **Master Plan (382 routes + 136 prototype screens + 332 numbered steps):** [LearnVow_TestPlan_Cycle-02.md](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/reports/cycle-02/LearnVow_TestPlan_Cycle-02.md)
- **7 Per-Role Reports:** `LearnVow_Report_{Guest,Reader,Author,PrintPartner,Admin,SuperAdmin,Support}.md`
- **4 Cross-Cutting Reports:** `LearnVow_Report_Relations.md` (21/21 pairs), `LearnVow_Report_Flows.md`, `LearnVow_Report_Security.md` (40 checks), `LearnVow_Report_UX_Mobile_Desktop.md` (28 viewport checks + 136-screen conformance)
- **8 Fix Prompt Packs:** `fix-prompts/cycle-02/LearnVow_FixPrompts_{Guest,Reader,Author,PrintPartner,Admin,SuperAdmin,Support,Security}.md`
- **Screenshots & Raw Evidence (`screenshots/cycle-02/`):** 7 live PNG screenshots + `evidence-live-rbac-matrix.csv` (462 rows) + `evidence-c2-bug-proofs.json` (19 proofs) + `evidence-live-robots.txt` + `evidence-composer-audit.json` (55 advisories)

### Coverage Proof Summary
- **Routes Audited:** **382 / 382** mapped in Plan §A.1; **77 key protected/admin/author/partner/support URLs × 6 roles (`462` live probes)** executed in `evidence-live-rbac-matrix.csv`; **281 Pest tests (4,089 assertions)** passed locally.
- **Role Pairs:** **21 / 21** evaluated with evidence in `LearnVow_Report_Relations.md`.
- **Prototype Screens:** **136 / 136** mapped in Plan §A.2 and scored in `LearnVow_Report_UX_Mobile_Desktop.md` (`72 MATCH · 34 DEVIATION · 30 DEFERRED`).
- **Viewports:** **7 / 7** (`360, 390, 430, 768, 1024, 1440, 1920`) × 4 pages = **28 live browser checks**.
- **Honest `BLOCKED` Items (requiring user input/access):** Live Super Admin login, live Approved Author UI (`author@learnvow.test` unapproved), live paid/POD commerce (0 paid books + placeholder `01700-000000`), live SMS/email inbox receipt (no designated test phone/email provided), cPanel MySQL password/cron/log inspection (no SSH key on host).
