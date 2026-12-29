# LearnVow Test Cycle-02 — Security Audit Report (§3.10)

> **Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) + local `fix/qa-2026-12-28 @ bce8281`  
> **Date:** 2026-12-29 | **Security Gate Threshold:** `≥ 95%` PASS required for GO  
> **Result:** **20 PASS · 10 FAIL · 8 WARN · 2 BLOCKED → Security Pass Rate: `52.6%` (`20/38` non-blocked; `50.0%` of `40`) — HARD `NO-GO`**

---

## 1. Complete Security Test Scorecard (§3.10)

| Test ID | Security Domain | Check | Result | Severity | Evidence |
|---|---|---|---|---|---|
| `B9-SEC-001` | Auth | Registration/Password policy & blocked user login | WARN | P2 | `WebAuthController:143` omits `min:2`/`max:128`/`min:10` vs API `EmailRegisterRequest` |
| `B9-SEC-002` | Auth | Session rotation, logout invalidation & web password reset Sanctum revocation | **FAIL** | P1 | `PasswordResetController.php:53` never calls `$user->tokens()->delete()`! |
| `B9-SEC-003` | Auth | Mandatory 2FA for Admin & Super Admin (`ADMIN-005`/`SUPER-002`) | **FAIL** | P1 | `AdminPanelProvider.php:44` sets `isRequired: false`; Print Partner has 0 2FA |
| `B9-SEC-004` | Auth | User enumeration (register, login, forgot password, phone) | WARN | P2 | Web `PasswordResetController.php:30` leaks `passwords.user`; API is neutral |
| `B9-SEC-005` | Authz | Forced browsing matrix across 77 live URLs × 6 roles (`462` probes) | **PASS** | — | **`0` unauthorized `200`s** on `/admin/*` or `/author/*` (`live-rbac-matrix.csv`) |
| `B9-SEC-006` | Authz | Horizontal IDOR sweep (12 object types) | **PASS** | — | Policies/inline checks enforce ownership across orders/books/payouts/devices/tickets/collections/highlights/PDFs |
| `B9-SEC-007` | Authz | Vertical role escalation (including `ADMIN-002` payout approval) | **PASS** | — | `Gate::forUser($admin)->allows('approve', $payout) === false` (`c2-bug-proofs.json`) |
| `B9-SEC-008` | Authz | Mass assignment on all 55 Eloquent models | **PASS** | — | 55/55 models define explicit `$fillable`; zero `$guarded = []` or `$request->all()` |
| `B9-SEC-009` | Authz | Support `/admin/sms-broadcast` over-privilege | **FAIL** | P1 | Live `200 OK` for `support@learnvow.test` — exposes all-user phone/email search & bulk send |
| `B9-SEC-010` | Authz | Private Reading Circle (`is_public=false`) access & join bypass | **FAIL** | P1 | `stranger_joined: true` (`c2-bug-proofs.json`); `showClub` also ignores `is_public` |
| `B9-SEC-011` | Injection | SQL injection sweep (live sort param + static code scan) | **PASS** | — | Live `sort=price_asc;DROP TABLE users--` → `200` (`93ms`); all 12 `*Raw()` calls static literals |
| `B9-SEC-012` | Injection | Stored/Reflected XSS (`JSON_HEX_TAG` + `reader.js:954` `innerHTML` + Banner URL) | **FAIL** | P1 | Blade JSON-LD safe (`JSON_HEX_TAG`), **but** `reader.js:954` injects unsanitized `chapter.content_html` via `innerHTML` under `'unsafe-inline' 'unsafe-eval'` CSP + `BannerResource:86` allows `javascript:`! |
| `B9-SEC-013` | Injection | Live CSRF enforcement on state-changing web POSTs | **PASS** | — | `POST /locale`, `/login/email`, `/logout`, `/contact` without CSRF → all **`419`** |
| `B9-SEC-014` | File Access | Direct URL access to paid/unpublished files & `book_files.$hidden` | **PASS** | — | All paid/raw paths `$hidden`; `/books/{paid}/download-free` & unentitled chapters blocked |
| `B9-SEC-015` | File Access | Signed URL `uid` binding, tampering & 15-min expiry | **PASS** | — | `uid` mismatch, bad signature & expiry return `403` |
| `B9-SEC-016` | File Access | Upload validation, magic bytes, R2 existence & traversal | **FAIL** | P1 | `PresignedUploadService.php:184-205` skips magic-byte check, skips R2 `exists()`, fake SHA-256 |
| `B9-SEC-017` | Logic | Checkout price/qty tampering, TrxID uniqueness & double-approve | **PASS** | — | Server computes all totals in integer poisha; unique TrxID + duplicate alert audited |
| `B9-SEC-018` | Logic | Self-gift royalty loop & partial-payout double-dip | **FAIL** | **P0** | Proven in `c2-bug-proofs.json`: self-gift = **`12000`**, partial payout = **`60000` still avail!** |
| `B9-SEC-019` | Logic | Subscription Pool `reading_seconds` hijack | **FAIL** | **P0** | Proven: Free reader `9999999`s = **`100.00%` (`7920/7920`)** of author pool! |
| `B9-SEC-020a` | Logic | PDF streaming missing 3-device limit | WARN | P1 | `ReaderChapterController.php:176-371` skips `DeviceService::enforceForContentAccess()` |
| `B9-SEC-020b` | Logic | Live Android Gateway HMAC negative check | **PASS** | — | No-sig & bad/expired-sig → **`401 application/json`** |
| `B9-SEC-020c` | Logic | SSLCommerz webhook fallback secret | WARN | P2 | `config/learnvow.php:55` defaults to public `'learnvow-sslcommerz-stub-secret'` when unset |
| `B9-SEC-021` | Logic | Referral farming on unverified email signup | **FAIL** | P1 | Proven: unverified `ref3@test.local` immediately granted **`active` Premium** to both users! |
| `B9-SEC-022a` | Abuse | OTP cooldown, 5-attempt 429 & phone rate limit | **PASS** | — | Enforced per phone + IP (`AppServiceProvider.php:176-200`) |
| `B9-SEC-022b` | Abuse | Email verification shared global `otp-phone:unknown` DoS bucket | **FAIL** | P1 | `routes/web.php:106-112` uses phone-keyed limiter on phone-less email requests! |
| `B9-SEC-022c` | Abuse | OTP cross-purpose replay (`phone_verify` → `auth`) | **FAIL** | P1 | Proven: **`REPLAYED_SUCCESS_USER_ID_4`** (`c2-bug-proofs.json`) |
| `B9-SEC-022d` | Abuse | Unthrottled guest APIs (`/api/v1/books`, `/search`, `/dictionary`, `/books/{slug}/search`) | WARN | P2 | Zero `X-RateLimit-*` headers live (`LAUNCH-CHECKLIST.md` deferred item) |
| `B9-SEC-022e` | Abuse | Email code missing attempt lockout | WARN | P2 | `EmailVerificationService.php:48` checks hash with no attempt cap |
| `B9-SEC-023a` | Transport | Live HTTPS, HTTP→HTTPS 301, TLS 1.3, HSTS, cookie flags (`Secure`, `HttpOnly`, `SameSite=Lax`) | **PASS** | — | All confirmed live on `https://vynixcore.top/` |
| `B9-SEC-023b` | Transport | Security headers on `/api/*` & CSP `'unsafe-inline' 'unsafe-eval'` | WARN | P2 | `GET /api/v1/books` lacks `X-Frame-Options`, `X-Content-Type-Options`, HSTS |
| `B9-SEC-024` | Config | Live sensitive-file & directory listing probe (`/.env`, `/.git/*`, `/composer.*`, `/vendor/`, `/build/`, `/images/`, `/horizon`, `/telescope`) | **PASS** | — | All returned `403`/`404` (`/.env`→`403`, `/.git/HEAD`→`403`, `/vendor/`→`301`→`404`, `/images/`→`403`) |
| `B9-SEC-025` | Data Exposure | API PII leaks (`reviews/{id}/reply`, `clubs/moderate`, `gifts/redeem`, `referrals`) + live unmasked Admin bKash (`ADM-SEC-1`) | **FAIL** | P1 | Proven in `c2-bug-proofs.json` + `live-rbac-matrix.csv` (`has_unmasked_017=True`) |
| `B9-SEC-026` | Audit | Audit log completeness (`auth.login_failed` on `/login/email`, post-approval book edits) | WARN | P2 | `audit_log_count: 0` on failed `/login/email` (`AuthService.php:257`) |
| `B9-SEC-027a` | Supply Chain | **`composer audit` — 55 unique advisories (21 pkgs): 1 CRITICAL (`livewire/livewire` RCE!), 15 HIGH** | **FAIL** | **P0** | `composer-audit.json` (`livewire/livewire` RCE, `spatie/laravel-medialibrary` arbitrary file read/delete, `symfony/http-foundation`, `eloquent-power-joins` SQLi, `egulias/email-validator` SMTP injection, `guzzlehttp/guzzle`, `openspout/openspout`, `masterminds/html5`, `symfony/html-sanitizer`, `symfony/mime`) |
| `B9-SEC-027b` | Supply Chain | **`npm audit --omit=dev` — 2 vulnerabilities (`1 high`, `1 moderate`) in `@xmldom/xmldom` / `epubjs`** | WARN | P2 | XML injection / ReDoS advisories; requires `epubjs@0.4.2` breaking upgrade evaluation |
| `B9-SEC-028` | Infra (external) | Production DB password strength (`caovbldc_lvuser` rated `0/100` in Dec 22 audit) | BLOCKED | P1 | No cPanel password/SSH access in this run; verify & rotate immediately |
| `B9-SEC-029` | Live Email/SMS | Live OTP delivery & brute-force against carrier SMS | BLOCKED | — | No designated test phone provided; zero real SMS sent |
| `B9-SEC-030` | Secrets | Zero committed secrets / debug calls (`dd`/`dump`/`TODO`) | **PASS** | — | `0` debug calls in `app/`, `routes/`, `resources/views/`; `opencode.json` untracked in `1068ff9` |
| `B9-SEC-031` | Auth | `Switch Account` CSRF-safe POST logout (`PARTNER-002`) | **PASS** | — | `GET /print-partner/login` returns `403` preserving active session |
| `B9-SEC-032` | Files | Watermarked PDF/EPUB isolation & `X-Robots-Tag: noindex` | **PASS** | — | Confirmed live on `/api/v1/books/{slug}/search` (`X-Robots-Tag: noindex, nofollow, noarchive`) |

---

## 2. Priority Security Remediation Order

1. **Immediate (P0):**
   - Run `composer update` to patch **`livewire/livewire` CRITICAL RCE**, **`spatie/laravel-medialibrary` arbitrary file read/delete**, **`symfony/http-foundation`**, **`eloquent-power-joins` SQLi**, **`egulias/email-validator`**, and pin semver ranges in `composer.json` (remove wildcard `"*"`!).
   - Fix **Partial Payout Double-Dip** (`AuthorEarningService.php:343-358`).
   - Fix **Subscription Pool Hijack** (`ReaderSyncController.php:34`, `AuthorEarningService.php:111`).
   - Fix **Self-Gift Royalty Bypass** (`BillingService.php:195,742`).
   - Fix **`ViewSupportTicket.php:61` fatal `500`**.
2. **Before Public Launch (P1):**
   - Deploy `fix/qa-2026-12-28` (`bce8281`) to close live `ADM-SEC-1` unmasked bKash & `ADM-BUG-1`.
   - Fix all 4 API PII leaks (`reviews/{id}/reply`, `clubs/moderate`, `gifts/redeem`, `referrals`) + Support `/admin/sms-broadcast` access + internal escalation note leak.
   - Fix global `otp-phone:unknown` email-verification DoS bucket + OTP cross-purpose replay + unverified referral farming + web password-reset Sanctum revocation.
   - Sanitize `reader.js:954` `fallbackEl.innerHTML` (DOMPurify) + enforce `http/https/` scheme on `Banner.link_url` + add 3-device check on PDF stream + enforce R2 existence/magic bytes on upload confirm.
   - Enforce mandatory 2FA for `admin`/`super-admin` & rotate weak cPanel MySQL password.
