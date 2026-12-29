# LearnVow Test Cycle-02 — UX (Mobile & Desktop) & Prototype v3.21 Conformance Report

> **Target:** `https://vynixcore.top/` (`isolatedContext=guest-qa-cycle02`) vs `docs/12-prototype-v3.21.html` (136 screens) & `DESIGN.md` (Quiet Daylight)  
> **Date:** 2026-12-29 | **Verdict:** **NO-GO** (Zero overflows & zero broken images, **but** sub-44px mobile reader controls, JS `Cache-Control` missing, cold `/` `>1 MB`, BN pagination/404/reader i18n bugs, and key Prototype v3.21 merchandising/UX deviations)

---

## 1. 7-Viewport Responsive Matrix (`28` Live Checks — `0` Overflows, `0` Console Errors)

| Page | `360×800` | `390×844` | `430×932` | `768×1024` | `1024×768` | `1440×900` | `1920×1080` |
|---|---|---|---|---|---|---|---|
| **`/` (Home)** | `360/360` · 0 err · 17 sub-44 | `390/390` · 0 err · 19 sub-44 | `430/430` · 0 err · 19 sub-44 | `753/768` · 0 err · 16 sub-44 | `1009/1024` · 0 err · 10 sub-44 | `1425/1440` · 0 err · 14 sub-44 | `1905/1920` · 0 err · 14 sub-44 |
| **`/books` (BN)** | `360/360` · 0 err · 13 sub-44 | `390/390` · 0 err · 15 sub-44 | `430/430` · 0 err · 16 sub-44 | `753/768` · 0 err · 21 sub-44 | `1009/1024` · 0 err · 21 sub-44 | `1425/1440` · 0 err · 23 sub-44 | `1905/1920` · 0 err · 23 sub-44 |
| **`/en/books/gitanjali`** | `360/360` · 0 err · 10 sub-44 | `390/390` · 0 err · 10 sub-44 | `430/430` · 0 err · 11 sub-44 | `753/768` · 0 err · 9 sub-44 | `1009/1024` · 0 err · 11 sub-44 | `1425/1440` · 0 err · 11 sub-44 | `1905/1920` · 0 err · 11 sub-44 |
| **`/reader/gitanjali`** | `360/360` · 0 err · 9 sub-44 | `390/390` · 0 err · 9 sub-44 | `430/430` · 0 err · 9 sub-44 | `768/768` · 0 err · 11 sub-44 | `1024/1024` · 0 err · 12 sub-44 | `1440/1440` · 0 err · 12 sub-44 | `1920/1920` · 0 err · 12 sub-44 |

- **Overflow Status:** **`0 / 28`** pages overflow horizontally!
- **Loaded Broken Images:** **`0 / 28`** (`6` off-screen images on `/` were deferred via `loading="lazy"`).
- **Fonts:** **`0`** requests to `fonts.googleapis.com` / `fonts.gstatic.com` — 100% self-hosted woff2 (`Hind Siliguri` + `Noto Serif Bengali`).
- **Performance:** Cold `/` TTFB `82 ms`, Load `444 ms`, **Transfer `1,159 KB` (> `1 MB` CWV target!)**; warm `/books` `277 KB`; warm `/en/books/gitanjali` `97 KB`; `/reader/gitanjali` `4,841 KB` (includes PDF + wasm). Largest covers: `a-course-of-pure-mathematics/card.webp` (`171 KB`), `a-christmas-carol/card.webp` (`146 KB`), `utilitarianism/card.webp` (`133 KB`), `white-fang/card.webp` (`120 KB`), `youth-and-two-other-stories/card.webp` (`106 KB`).
- **Caching:** `/build/assets/*.js` has **NO `Cache-Control` header**; CSS/fonts/covers are `max-age=604800` (7 days, not 1 year `immutable`).

---

## 2. EN/BN Localization & Accessibility Audit

- **Formal Bengali Pronoun (`আপনি`):** **PASS** — `0` occurrences of informal `তুমি`/`তোমার`/`তোমাকে`/`তোমাদের`/`তোমরা` across all BN pages!
- **Confirmed i18n Bugs:**
  1. `/books` (BN): English pagination (`« Previous Next »` / `Showing 1 to 12 of 184 results`).
  2. `/reader/gitanjali`: Mixed EN+BN digits (`You are on page ২ of ২০০ (১%)`, topbar `গীতাঞ্জলি · 2/200`).
  3. `/bn/nonexistent-404-test`: ASCII `2026` in footer & `<title>` transliterates `লার্নভাউ`.
  4. `/search?q=gitanjali`: `"1 books found"` grammar bug.
  5. `/bn` footer minor parenthetical English (`(FAQ)`, `(Privacy Policy)`, `(Terms of Service)`).
  6. Duplicate English subtitle rendered on `/bn` & `/` cards when identical to title.
- **Accessibility / Tap Targets (`≥ 44px`):**
  - PDF reader mobile toolbar wraps into **3 rows** on `360×800` with **`28×32`–`32×32`** buttons (`−`, `+`, `1P`, Pin, Fullscreen).
  - Book card title links (`22–26px` height), License pill (`36px`), desktop `Search` button (`73×36`).
  - `360px` card clipping: `Girish Chandra Ghos|` on `প্রফুল্ল`; `পাবলিক ডোমেইন` badge overlaps top-left text of scanned covers; `Gitanjali` cover is a blank scanned library stamp.

---

## 3. Prototype v3.21 (`136` Screens) Conformance Summary

| Role | Proto Screens | Match | Deviation (Launch-Relevant) | Deferred / Phase 2–3 | Key Deviations vs Live |
|---|---:|---:|---:|---:|---|
| **Guest** | 16 (`#1–#16`) | 12 | 2 | 2 | `#15 redeemGift` auth-gated (not Guest); `#2 onboarding` (`LV-015`) deferred; `#1 splash`/`#8 appUpdate` app-only |
| **Reader** | 66 (`#17–#82`) | 29 | 14 | 23 | Home lacks `Popular now`, `Islamic`, `Editors' Pick`, `Reading right now`, `Banners`, AdSense slot; `/support-chat` synchronous (no live chat); no global Dark Mode; no web Change Password / Notification prefs; 6 screens mobile-only in nav; Wallet labeled `"Account Balance"`; Phase 2/3 screens (`tasteProfile`, `points`, `comments`, `badges`, `familyProfiles`, `importFiles`, `communityFeed`, `academicSection`, etc.) deferred |
| **Author** | 15 (`#83–#97`) | 10 | 5 | 0 | Missing 5-step readiness gate, missing post-edit re-approval, missing `Unpublish` toggle, `90%` max promo vs `50%`, missing at-cost author print-copy checkout |
| **Admin** | 18 (`#98–#115`) | 11 | 5 | 2 | Missing live Banner rendering & Featured Book picker (`#111`), missing `adminPartners` directory (`#110`), no Category/Page/Banner Delete (`ADM-BUG-2`), `institutionPlan` (`#115`) deferred |
| **Super Admin** | 14 (`#116–#129`) | 7 | 4 | 3 | Missing batch payout release (`#117`), pool runner (`#118`), live backup trigger (`#124`), optional vs mandatory 2FA; `#126–#128` intl Phase D deferred |
| **Print Partner** | 4 (`#130–#133`) | 2 | 2 | 0 | Missing printable packing slip/delivery label (`#131`), missing COD collection total, missing capacity/holidays profile fields (`#133`) |
| **Support** | 3 (`#134–#136`) | 1 | 2 | 0 | `ViewSupportTicket` 500, no live chat, no canned FAQ-snippet insert, Support has bulk `/admin/sms-broadcast` |
| **TOTAL** | **136** | **72** | **34** | **30** | — |

---

## 4. Saved Screenshots (`screenshots/cycle-02/`)

- [b8-home-360x800-en.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-home-360x800-en.png)
- [b8-home-1440x900-en.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-home-1440x900-en.png)
- [b8-home-bn-360x800-clipping.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-home-bn-360x800-clipping.png)
- [b8-book-gitanjali-360x800.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-book-gitanjali-360x800.png)
- [b8-reader-gitanjali-360x800-toolbar.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-reader-gitanjali-360x800-toolbar.png)
- [b8-reader-gitanjali-1440x900-digits.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-reader-gitanjali-1440x900-digits.png)
- [b8-404-bn-1440x900-ascii-year.png](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/screenshots/cycle-02/b8-404-bn-1440x900-ascii-year.png)
