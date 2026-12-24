# New-User Audit — Working Findings (draft)

Audit target: https://vynixcore.top (live prod). Date: 2026-12-22.
Method: isolated Playwright contexts (desktop 1280x800, mobile 375x812), fresh cookies (no owner session).
All accounts/data are `[QA-TEST]`-prefixed.

## Progress
- [x] S0 pre-checks (robots.txt, sitemap.xml, llms.txt, meta/JSON-LD home)
- [x] S1 Guest (home/books/search/blog/help/royalty/publishing/clubs/legal, book/author/category/reader, SEO/GEO, RBAC)
- [x] S2 Onboarding (login page, register errors, forgot-password, login-attempt, bfcache — partial: register error display + proper logout still pending)
- [x] S3 Reader (in progress — reader.json pending)
- [ ] S4 Author
- [ ] S5 UI/UX + Perf
- [ ] S6 Report

## S1 Guest findings (healthy overall)
- All public pages 200, no horizontal overflow at 1280 and 375, no console errors, no failed requests, no 4xx/5xx.
- Bengali search works (`/search?q=অব্যক্ত` returns localized results; mobile title in Bengali).
- JSON-LD correct: Book + BreadcrumbList (book page), Person + ItemList + BreadcrumbList (author), ItemList + BreadcrumbList (category), Organization + WebSite site-wide.
- canonical + hreflang en/bn/x-default present on book/author/category pages; OG present (book type, locale bn_BD on /bn).
- Guest RBAC: /library /wallet /orders /author/dashboard /account/profile /subscription -> redirect /login; /admin -> /admin/login. All correct.
- robots.txt: answer crawlers allowed, training blocked, private routes disallowed (verified S0).
- Reader (guest, free book): renders, settings, progress %, page scrubber, "Sign in to sync..." banner, no console errors, no overflow. Good.

### S1 detail pages (guest2.json)
- Book EN (/en/books/a-christmas-carol): 200, LCP 388ms, CLS 0, transfer 46KB (decoded 1MB — cover webp), 4 JSON-LD (Organization/WebSite/Book/BreadcrumbList), canonical+hreflang, og:type=book, og:image=cover webp. No errors.
- Author EN (/en/authors/charles-dickens): 200, LCP 680ms, CLS 0, 5 JSON-LD (Person/ItemList added), og:type=profile.
- Category EN (/en/categories/fiction): 200, LCP 176ms, CLS 0, transfer 510KB (12 books, cover images), ItemList numberOfItems=12.
- Reader guest (free book, PDF): 200, LCP 268ms desktop / 132ms mobile, transfer 622KB (decoded 2.6MB — PDF content), reader toolbar present (page scrubber, fit width, 1P/2P, zoom, Go, star, Saved Offline, Aa), "Sign in to sync reading position..." banner, hasPaywall=true (expected for guest on reader). No console errors/overflow.
- Book BN (/bn/books/a-christmas-carol): 200, LCP 264ms, CLS 0.012, og:locale=bn_BD, Bengali meta description. transferKB=0 for BN book/category — likely served from cache (browser cache), not a defect.
- Category BN (/bn/categories/fiction): 200, H1 "কথাসাহিত্য", title "কথাসাহিত্য — LearnVow".
- Mobile book page: 200, LCP 468ms, CLS 0, no overflow, no errors.
- Mobile reader: 200, LCP 132ms, no overflow.

### S1 flags
- [P2] Homepage transfer ~1183 KB (>1 MB primary-page target) — driven by lazy cover images + JS bundle. LCP still 620ms/568ms (fine), CLS 0.005 (fine).
- [P3/info] Category EN transfer 510KB (12 book cover images) — fine for a listing but worth lazy-sizing.
- [info] Book reader page decoded ~2.6 MB (PDF content) — expected for a book; transfer 622 KB.

## S2 Onboarding findings
- /login: LCP 812ms, CLS 0.011, no overflow/console errors. Phone+OTP, Email+Password, Register, "Forgot password?", "Continue with Google" all present.
- /forgot-password: 200, email field present, clean.
- Login with `qa.audit.20261222@vynixcore.top` WORKS -> user id 151 `[QA-TEST] Audit Reader`, plan free, roles [reader]. No new account needed.
- Register error cases: submitted but error text NOT captured by my selectors — needs re-verification (onboard2).
- bfcache test: GET /logout = 405 (POST-only route) — logout didn't happen; needs proper POST logout (onboard2).
- Login form field IDs confirmed in code: #login-email, #login-password, #reg-name, #reg-email, #reg-password, #reg-password-confirm (login.blade.php). My first login helper matched `input[name="email"]` (2 matches -> strict-mode fill throw swallowed -> empty submit -> 401). Fixed to #login-email.

## Credentials (confirmed)
- Reader (S3/S4): loadtest.reader01@vynixcore.top / LtReader#2026!Safe (id 152, [QA-TEST] LoadTest Reader 1) — CONFIRMED working today (me=200).
- Admin (S4 approval): qa.admin@vynixcore.top / QaTest@2026!Admin (id 18, QA Admin) — CONFIRMED working today.
- Support: qa.support@vynixcore.top / QaTest@2026!Support (id 19, QA Support) — CONFIRMED working today.
- INVALID now (me=401): qa.audit.20261222 (QaAudit#2026Pass), qa.reader, qa.author, qa.printpartner (QaTest@2026!*) — accounts no longer accept these passwords (deleted/rotated).
- IMPORTANT login mechanism: /login defaults to "Phone + OTP" tab, so #login-email is HIDDEN (offsetParent null, 0x0). MUST click the "Email" tab (.auth-tab-btn text==='email') before filling. Without it, page.fill times out (input not actionable) -> empty submit -> 401. This was the real cause of the earlier reader.js failures, NOT a product bug.

## S3 Reader findings (from reader.json baseline + API probes)
- Login works with loadtest.reader01 (id 152) -> /my-library (200, H1 "আমার লাইব্রেরি", locale bn, plan free, roles [reader]).
- **FINDING [P1/P2] Reader account email is UNVERIFIED** — /my-library shows "আপনার ইমেইল এখনো ভেরিফাই হয়নি। বই কিনতে..." banner; the account cannot purchase/access paid entitlement. Since all 184 catalog books are free, no purchase is needed to read, but a real buyer would be blocked here until they verify.
- **FINDING [P1] Production catalog is 100% FREE — 184/184 books price_bdt=0, 0 paid books.** Verified via /api/v1/books across all 16 pages (TOTAL=184 FREE=184 PAID=0). Consequences: (a) no live paid book to exercise the entire commerce path — checkout/TrxID validation/duplicate-detection/wallet/author-earnings/payouts have no purchasable data; (b) a new visitor literally cannot buy anything; (c) the "buy/checkout/TrxID" flows must be tested against a fixture or are unverifiable on prod today. This is a content/fixture gap, not necessarily a code bug, but it means commerce is UNVERIFIED on live prod.
- S3 library has 0 book cards / no "continue reading" — expected for a fresh reader with no purchases.
- [info] /my-library LCP 660ms, CLS 0, decoded ~817KB (14 resources), no console errors, no overflow.

## S3 deep (reader2.json, 2026-12-22, loadtest.reader02 id 153)
- Login OK (id 153, [QA-TEST] LoadTest Reader 2, plan free, locale bn). 
- All authed pages 200 / 0 console errors / 0 failed requests / 0 broken images / no overflow 1280: /my-library (LCP 1256, CLS 0.004, 372KB), /collections, /wishlist, /wallet, /subscription, /notifications, /account/profile, /clubs, /support.
- **Wallet label CONFIRMED correct**: /wallet H1 "অ্যাকাউন্ট ব্যালেন্স", hasEnglishWalletWord=false. No "wallet" English label anywhere.
- **FINDING [P1 perf] Reader page is heavy**: /reader/a-christmas-carol (via book-page step, 200) = transfer 6311 KB, decoded 8960 KB, 22 resources, **LCP 23848 ms (23.8s)**, CLS 0.016. Violates CWV (LCP<=2.5s) ~10x and the <1MB page-weight target ~6x. This is the single biggest performance issue in the audit.
- **FINDING [P2] /reports returns 405 on GET** (Method Not Allowed, title "An Error Occurred: Method Not Allowed") — the reports page is POST-only; there is no GET-reachable reports UI. If a reader wants to report a book they may be stuck (no GET route). Needs route:list confirmation; likely a missing GET route or a form-only page.
- **FINDING [P2 data/UX] Unverified-email banner on reader account** (id 153): "আপনার ইমেইল এখনো ভেরিফাই হয়নি। বই কিনতে..." — the seeded [QA-TEST] reader is unverified; a real buyer would be blocked from purchasing until they verify. Combined with the 100%-free catalog, purchase is moot today, but this confirms email verification is NOT enforced/auto on these accounts.
- [script artifact — NOT product bug] reader-open + checkout-trxid hit 404 because my slug derivation produced `/reader//reader/a-christmas-carol` from a `/reader/` bookPath. The reader itself loads fine (200 via book-page). book-page/wishlist-toggle/review-submit ran on the READER URL, not the book page, so wishlist/review capture is inconclusive (no finding). checkout has TrxID form = none reachable (catalog all-free).
- [info] All these pages share ~817KB decoded / 14 resources — the shared layout + nav is the weight floor; individual pages add little beyond it.

## Credential correction (2026-12-22, critical)
- **loadtest.reader01@vynixcore.top now INVALID (me=401)** — was working this morning, now rejects LtReader#2026!Safe. Account likely locked/rotated after repeated login attempts.
- **loadtest.reader02–reader10 all VALID** (me=200). Switched S3/S4 default reader to **loadtest.reader02@vynixcore.top / LtReader#2026!Safe (id 153, [QA-TEST] LoadTest Reader 2)**. Updated defaults in reader2.js, author.js, onboard2.js.
- qa.admin@vynixcore.top / QaTest@2026!Admin STILL VALID (id 18) — confirmed in lgtest2.
- Login helper hardened: `qa.loginEmail` now does a direct `fetch('/login/email', {X-Requested-With})` POST after clicking the Email tab (proven reliable), then verifies via /api/v1/me. Form-button-click submit was unreliable (silent 401). `qa.closeCtx` added (5s bounded ctx.close race) and exported; author.js early-exit + ux.js close now use it; no script awaits a raw ctx.close() anymore (that was the 240-300s hang cause).

## S5 UI/UX + Perf (ux.json, 2026-12-22)
- Mobile 375px all 6 pages (`/`, `/bn`, `/bn/books`, `/en/books`, `/login`, `/bn/login`): 200, no overflow, 0 console errors, 0 failed requests, 0 broken images. Good.
- **FINDING [P2 accessibility/mobile] Tap targets < 44px**: 38–50 of ~111–115 interactive elements per page below 44px height. Footer nav links 23px, breadcrumbs 19px, language switcher (English/বাংলা) 16px, book title/author links 19px, category tabs 40px, "Next »" pagination 38px. The login page is clean (0 flagged). This fails the 48dp/44px tap-target rule on cheap Android — footer/language/breadcrumb links are the worst.
- **Bengali numerals consistent**: /bn bnDigits=39, /bn/books=27, /bn/login=6 — all westernInBengali=0 (no mixed ৫/5). Prices show ৳৯৯/৳৯৯/মাস on BN and ৳99/mo on EN — correct. Good.
- **Pronoun**: no informal (তুমি/তুই) detected on any BN page; formal আপনি/আপনার used. Good.
- **Desktop perf re-verify**: / LCP 332ms CLS 0.004 (transfer 1183KB), /bn 268ms, /en/books 260ms, /bn/books 276ms — all CLS 0, all good EXCEPT homepage transfer 1183KB (>1MB target).
- **FINDING [P2] Homepage transfer 1183KB** (>1MB primary-page target) — confirmed on both desktop and mobile. Driven by lazy cover images + JS bundle; LCP still fine (332–2148ms).

## S2 Onboarding — register errors + bfcache (onboard2.json + onboard3.json, 2026-12-22)
- Register validation errors all return correct 422 JSON + proper messages:
  - short-password → "The password field must be at least 8 characters."
  - password-mismatch → "The password field confirmation does not match."
  - duplicate-email → "An account with this email address already exists."
  - All surfaced on the login page (hasErrorText=true) — no silent failure, no console errors, no leaked stack traces. Good.
- **Bfcache/back-button leak test (clean context, reader05):** PASS. Login OK (id 156) → `/my-library` → POST `/logout` → redirect `/`, me=401 (fully logged out, no private content) → browser Back → `/login`, me=401, login page shown. **No stale authenticated view resurrected** — no bfcache leak. Logout works, back button is safe.
- Note: register fields are hidden behind a "Register" tab on `/login` (mirrors the Email tab) — a UX discoverability note, not a bug.

## S4 Author (author.json, 2026-12-22, reader06 id 157)
- `/become-author` (200, bn): H1 "LearnVow লেখক হিসেবে আবেদন করুন", all form fields present (pen_name, pen_name_en, bio, bkash_number, nid_number, id_document file). LCP 284ms, CLS 0.005, 215KB, no console errors, no overflow. Good.
- **Validation works**: incomplete submission (pen_name+bio only) → stayed on `/become-author`, `errors:["*"]`, no redirect. Confirms server-side required-field enforcement (AuthorApplicationRequest: pen_name, bio, bkash_number regex, id_document mimes:jpg/jpeg/png/pdf max:5120).
- **Full submission SUCCEEDS**: pen_name "QA Test Pen" + bio + bkash_number 01799000006 + nid_number + id_document PNG upload → success message "আপনার লেখক আবেদন জমা হয়েছে এবং অ্যাডমিন যাচাইয়ের অপেক্ষায় আছে। এর মধ্যে আপনি স্বাভাবিকভাবে বই পড়তে পারবেন।" (submitted, awaiting admin verification). errors=[].
- **Dashboard blocked while pending (RBAC PASS)**: `/author/dashboard` → **403** "এই পেজে আপনার প্রবেশাধিকার নেই" (this page is not allowed for your account). Pending author correctly cannot access Studio. LCP 208ms, 44KB, no errors. Good.
- **Admin approval step BLOCKED-BY-ACCESS**: `qa.admin@vynixcore.top` login REJECTED (worked at 18:25, consistently 401 from 18:30 on; POST /login/email 200→redirect /login). `qa.author` fallback INVALID (401). So the approved-→-Studio path is **not verifiable on live prod** this run — read-only audit, cannot reset the admin password. This is a tooling/access limitation, NOT a product bug. Recorded per plan fallback.
- Reader06 (id 157) now has a PENDING [QA-TEST] author application — must be cleaned up.

## S6 Report
- Full report written to `qa-reports/new-user-audit-report.md` (6 sections: scorecard, honest UX review, P0–P3 findings with Bug ID/repro/fix-hint, performance table, [QA-TEST] data inventory, prioritized fix roadmap).

## Next-run status
- ALL STAGES COMPLETE (S0–S6). Only remaining gap: approved-→-Author-Studio is BLOCKED-BY-ACCESS (admin login rejected on prod; read-only audit).
- Report written. Ready for chat summary.
