# QA রিপোর্ট — <Role Name> (<YYYY-MM-DD>)

- **Target URL:** `<http://127.0.0.1:8000 or https://vynixcore.top (--prod)>`
- **Run Status:** `COMPLETE` | `PARTIAL` | `SKIPPED` | `BLOCKED-BY-UPSTREAM`
- **Audited Commit:** `<short-hash>`
- **Role / Test Account:** `<role>` (`<email/id — NEVER write passwords>`)
- **Findings JSON:** `findings/<file_no>-<role>-findings.json`
- **Capabilities Verified / Fallback:** `<capabilities set or fixture-fallback note>`
- **Duration & Slow Routes:** `<duration_seconds>s` | Slow routes (`> 3000ms`): `<none or /path (ms)>`
- **DB Checks & Log Errors Matched:** DB passed `<N>` / failed `<M>` | `laravel.log` matched errors: `<K>`
- **Viewports & Locales:** `1280×800` (Desktop) & `375×812` (Mobile), `EN` & `BN`
- **Prototype Reference:** `docs/12-prototype-v3.21.html` & `docs/03-roles-and-permissions.md`
- **Severity Scale:** `P0` = Login/500/Data-loss/Security-bypass · `P1` = Core flow broken/bfcache/Overflow/Console error · `P2` = UI/Cosmetic/Minor localization/N+1/Prototype gap
- **Finding ID Prefixes:** `GUEST`, `READ`, `AUTH`, `ADM`, `SADM`, `SUP`, `PRINT` (e.g., `AUTH-003`)

---

## ১. সারসংক্ষেপ (Executive Summary)
- **মোট সমস্যা:** `N` টি (**P0:** `0`, **P1:** `0`, **P2:** `0`) | **OPEN:** `N` | **FIXED-PENDING-RETEST:** `0` | **VERIFIED-FIXED:** `0` | **REOPENED:** `0` | **BLOCKED-BY-UPSTREAM Steps:** `0`
- **Production-Readiness মন্তব্য:** *(মানুষের মতো বাস্তব অভিজ্ঞতা ও রোল-স্ট্যাবিলিটির সংক্ষিপ্ত মূল্যায়ন)*

---

## ২. সমস্যার তালিকা (Detailed Findings)

| ID | Severity | Status | Route | Symptom (কী হচ্ছে vs কী হওয়া উচিত) | Repro ধাপ (click-by-click) | Screenshot | Laravel Log Trace (Exception + file:line) | DB Row & `audit_logs` | Suspected Files & Root Cause |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **AUTH-001** | **P1** | `OPEN` | `/author/books/create` | ... | 1. ...<br>2. ... | [03-author-05-upload-epub.png](screenshots/03-author-05-upload-epub.png) | `None` বা `Exception @ File.php:42` | `OK` বা `Mismatch` | `laravel/...:line` — ... |

---

## ৩. Cross-Role Real-Time Data-Flow ও DB-Level Verification টেবিল

| কী ইনপুট / সাবমিট করা হলো | কোন রোলের কোথায় আউটপুট দেখার কথা | UI Verified? | DB Row ও `audit_logs` যাচাই (poisha / ledger / state) | বিস্তারিত পর্যবেক্ষণ (Reload / Re-login সহ) |
| :--- | :--- | :--- | :--- | :--- |
| `[QA-TEST] ...` | `<Consumer Role>` `/...` | **হ্যাঁ / না** | `table#id`: OK / Mismatch (`audit_logs#id`) | ... |

---

## ৪. UX পর্যবেক্ষণ ও উন্নতির সাজেশন (Human Experience & Recommendations)
*(একজন সাধারণ বাংলাদেশি ইউজার হিসেবে ব্যবহার করে যা মনে হয়েছে — কনফিউজিং ফ্লো, অতিরিক্ত ক্লিক, বাংলা অনুবাদের স্বাভাবিকতা, মোবাইল কম্ফোর্ট, এবং কী যোগ করলে প্রোডাক্টটা আরও ভালো হতো)*

1. **[UX সাজেশন ১]:** ...
2. **[UX সাজেশন ২]:** ...

---

## ৫. Prototype গ্যাপ (প্রোটোটাইপে আছে, লাইভ অ্যাপে নেই বা আংশিক)

| Feature | Prototype Reference | এখন যা আছে | কী Missing |
| :--- | :--- | :--- | :--- |
| ... | Screen #... | ... | ... |

---

## ৬. যা একদম ঠিক আছে (পরে আবার টেস্ট করতে হবে না)
- **Auth & `bfcache` (`Logout → Back`):** ...
- **RBAC & IDOR Probes:** ...
- **Upload Fixtures (Valid & Sad-Path Rejection):** ...
- **Responsive (`1280×800` & `375×812`), Console (`0` errors) & Images (`0` broken):** ...
- **EN & BN Localization (`আপনি`, `BnNumeral`):** ...

---

## ৭. Performance ও Codebase Health নোট
- পেজ লোড টাইম ও TTFB (`< 3000ms` টার্গেট): ...
- Codebase চেক (`N+1` / `with()`, `paginate()`, `getStateUsing()`, `authorize()`): ...

---

## ৮. `[QA-TEST]` তৈরি হওয়া টেস্ট ডেটা ও ক্লিনআপ তালিকা
- তৈরি করা রেকর্ডসমূহ (ক্লিনআপের জন্য): ...
- ব্যবহৃত অটো-জেনারেটেড ফিক্সচার: `qa-reports/<YYYY-MM-DD>/fixtures/`

---

## ৯. মালিকের জন্য প্রশ্ন (Decisions Needed)
1. ...
