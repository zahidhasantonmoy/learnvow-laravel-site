# LearnVow প্রি-প্রোডাকশন QA রিপোর্ট — Author রোল (শুধু Onboarding ও Studio)

- **টার্গেট URL:** `https://vynixcore.top` (সর্বশেষ কমিট `d08f1a1`)
- **তারিখ:** ২০২৬-১২-২৮
- **ব্রাউজার কনটেক্সট:** ২টি isolated incognito কনটেক্সট (`author-qa-onboard`, `author-qa-studio`)
- **কোড পরিবর্তন:** **না** (শুধু অডিট ও রিপোর্ট)
- **পেমেন্ট / পেআউট নিরাপত্তা:** কোনো আসল পেমেন্ট/পেআউট বা বুকমার্কেটিং পরিবর্তন করা হয়নি।
- **স্ক্রিনশট নোট:** MCP workspace root সীমাবদ্ধতায় PNG স্ক্রিনশট সেভ হয়নি; উভয় সেশনের **ভিডিও রেকর্ডিং** নিচে যুক্ত আছে।

---

## ১. চূড়ান্ত রায় (Final Verdict)

> ### **NOT READY FOR VERDICT — PARTIAL (`BLOCKED` — অনুমোদিত Author অ্যাকাউন্ট নেই)**
>
> **Onboarding, pending gate, RBAC/IDOR এবং সিকিউরিটি হেডার সব `PASS`**, কিন্তু **`author@learnvow.test` লাইভ সাইটে এখনো Approved Author নয়** (সব ১৩টি `/author/*` স্ক্রিন `403` দিয়েছে এবং `/become-author`-এ খালি আবেদন ফর্ম দেখিয়েছে)। তাই **Approved Author Studio-এর ১৩টি স্ক্রিন, কন্টেন্ট লাইফসাইকেল, এডিটর, আপলোড, আর্নিংস/পুল/পেআউট** এই পাসে **`Not tested`** রাখা হয়েছে।

---

## ২. চেকলিস্ট টেবিল (Onboarding + Security + Author Studio)

| এরিয়া | ফিচার / URL | স্ট্যাটাস | মন্তব্য |
| --- | --- | :---: | --- |
| **১. Onboarding** | নতুন অ্যাকাউন্ট রেজিস্ট্রেশন (`QA Test Author`) → `/email/verify` | **Pass** | HTTP `200`, স্ট্যাটাস টোস্ট ও `0` JS এরর |
| **১. Onboarding** | আনভেরিফাইড ব্যানার ও Reader `/library` (`200`) | **Pass** | একই অ্যাকাউন্টে লাইব্রেরি ঠিকমতো লোড হয় |
| **১. Onboarding** | `/become-author` লোড ও খালি ফর্ম ভ্যালিডেশন | **Pass** | `pen_name`, `bio`, `bkash_number`, `id_document` required |
| **১. Onboarding** | `/become-author` ভুল bKash (`12345`) ও missing NID ভ্যালিডেশন | **Pass** | সার্ভার এরর দেয় ও পুরনো ইনপুট ধরে রাখে (নিট: ক্লায়েন্ট-সাইড `pattern` নেই) |
| **১. Onboarding** | `/become-author` বৈধ PNG/PDF আপলোডসহ সাবমিশন | **Not tested** | ব্রাউজার সাব-এজেন্ট কনটেক্সটে লোকাল ফাইল তৈরি/আপলোডের টুল নেই |
| **১. Onboarding** | `/author/dashboard` ও `/bn/author/dashboard` (plain/unapproved reader) | **Pass** | `/bn/author/dashboard` → `302` → `/author/dashboard` (`403`, বাংলা `৪০৩ — প্রবেশাধিকার সংরক্ষিত`) |
| **১. Onboarding** | `/forgot-password` ভ্যালিডেশন (খালি ও ভুল ইমেইল) | **Pass** | HTML5 ও সার্ভার এরর দেয় (নিট: BN লোকেলে এরর ইংরেজিতে) |
| **১. Onboarding** | Logout → Browser Back (`bfcache` চেক) | **Pass** | Back চাপলে `/library` → `302` → `/login`, কোনো ক্যাশড ডেটা নেই |
| **২. Dashboard** | `/author/dashboard` (Approved Author) | **Not tested** | **Blocked:** `author@learnvow.test` লাইভে Approved Author নয় (`403`) |
| **৩. Lifecycle** | Book Create / Draft / Edit / Submit / Preview / Unpublish / Delete | **Not tested** | **Blocked:** `403` |
| **৪. Editor** | বাংলা টেক্সট, লং কনটেন্ট, XSS, ফরম্যাটিং, Autosave, Unsaved Warning | **Not tested** | **Blocked:** `403` |
| **৫. Uploads** | Cover / EPUB / PDF / Audio আপলোড UI | **Not tested** | **Blocked:** `403` |
| **৬. Money** | `/author/analytics`, `/reviews`, `/earnings`, `/pool`, `/payouts` | **Not tested** | **Blocked:** `403` |
| **৭. Studio** | `/author/promotions`, `/audio`, `/print-copies`, `/settings`, `/tax-kyc` | **Not tested** | **Blocked:** `403` |
| **৮. RBAC/IDOR** | Admin/Super Admin/Support/Print Partner রুট (`/admin/*`, `/print-partner`) | **Pass** | সবগুলোতেই `403` |
| **৮. RBAC/IDOR** | `/print-partner/login` Switch Account গার্ড | **Pass** | `403` দেয়, সেশন সচল থাকে (`/library` → `200`) |
| **৮. RBAC/IDOR** | Cross-author IDOR (`/author/books/1/edit`, `/books/5/edit`, `/payouts/1/statement`) | **Pass** | সবই `403`/`404`, কোনো ডেটা লিক হয়নি *(Approved Author দিয়ে পুনরায় যাচাই প্রয়োজন)* |
| **৯. UI/Resp** | Approved Author Studio ১৩টি স্ক্রিন (`375px`/`768px`/`1280px`, EN/BN) | **Not tested** | **Blocked:** `403` |
| **১০. Security** | `<meta name="robots" content="noindex, nofollow">` ও `Cache-Control: no-store` | **Pass** | সব ১৩টি `/author/*` রেসপন্সেই নিশ্চিত |

---

## ৩. বাগ ও পর্যবেক্ষণ তালিকা

| ID | Severity | পেজ URL | সমস্যা | প্রত্যাশিত | প্রকৃত ফলাফল |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **AUTH-QA-1** | **High (QA Blocker)** | `/author/*` | `author@learnvow.test` লাইভ প্রোডাকশনে Approved Author নয় | `.credential/credential.txt`-এ থাকা Author টেস্ট অ্যাকাউন্ট অনুমোদিত থাকবে | সব ১৩টি `/author/*` স্ক্রিন `403` দেয় ও `/become-author`-এ খালি ফর্ম দেখায় |
| **AUTH-QA-2** | **Low (i18n)** | `/forgot-password` (BN) | বাংলা লোকেলে ভ্যালিডেশন ও ফুটার সাল ইংরেজি | বাংলা এরর মেসেজ ও `২০২৬` | `"The email field is required."`, `© 2026 LearnVow।` |
| **AUTH-QA-3** | **Low (UX)** | `/become-author` | `bkash_number` ইনপুটে HTML5 `pattern` নেই | ক্লায়েন্ট-সাইডেই `01XXXXXXXXX` যাচাই | `12345` সাবমিট হওয়ার পর সার্ভার থেকে এরর আসে |
| **AUTH-QA-4** | **Low (Consistency)** | `/en/library` | `/en/library` `404` দেয় (কাজ করে `/library` ও `/my-library`-তে) | হয় `/library`-তে রিডাইরেক্ট নতুবা `200` | `404` |

---

## ৪. তৈরিকৃত টেস্ট অ্যাকাউন্ট (রিমুভ করার জন্য)
- **নাম:** `QA Test Author`
- **ইমেইল:** `qa.author.20261228@learnvow.test` (রোল: `reader`, কোনো আবেদন বা বই সাবমিট হয়নি)
- `author@learnvow.test`-এ কোনো ডেটা পরিবর্তন করা হয়নি।

## ৫. বাকি ১৩টি Author Studio স্ক্রিন টেস্ট করার পরবর্তী ধাপ
`/admin/authors` থেকে **`author@learnvow.test`** অথবা **`qa.author.20261228@learnvow.test`**-কে অনুমোদন (Approve) করে দিন (অথবা আমাকে QA Admin দিয়ে *শুধু* `qa.author.20261228@learnvow.test` অনুমোদন করার অনুমতি দিন)। এরপরই আমি বাকি সব **১৩টি Approved Author Studio স্ক্রিন, কন্টেন্ট লাইফসাইকেল (Draft → In Review → Guest `404`), Editor/XSS ও Payout গার্ড** সম্পূর্ণ টেস্ট করে ফাইনাল রায় দিতে পারব।

*(ভিডিও রেকর্ডিং: [Onboarding](file:///C:/Users/zahid/.gemini/antigravity/brain/0b1be5aa-149e-44c2-b206-38ee88fc873d/recording.mp4), [Studio/RBAC](file:///C:/Users/zahid/.gemini/antigravity/brain/f4bed6e1-f83c-488d-85f2-29d27bb8e6cb/recording.mp4))*
