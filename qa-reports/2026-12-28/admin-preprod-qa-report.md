# LearnVow ডিপ প্রি-প্রোডাকশন QA ও সিকিউরিটি রিপোর্ট — Admin রোল

- **টার্গেট URL:** `https://vynixcore.top` (সর্বশেষ কমিট `0bd0324`)
- **তারিখ:** ২০২৬-১২-২৮
- **টেস্ট অ্যাকাউন্ট:** `admin@learnvow.test` (রোল: `admin` — Super Admin নয়)
- **ব্রাউজার কনটেক্সট:** ২টি ফ্রেশ isolated incognito কনটেক্সট (`admin-preprod-qa`, `admin-preprod-crud`)
- **কোড পরিবর্তন:** **না** (শুধু অডিট ও রিপোর্ট; ফিক্স অনুমোদনের পর করা হবে)
- **লাইভ ডেটা নিরাপত্তা:** কোনো আসল ইউজার, বই, লেখক, অর্ডার, পেমেন্ট, সাবস্ক্রিপশন, প্রিন্ট অর্ডার, পেআউট বা সেটিং পরিবর্তন করা হয়নি। কোনো SMS/Email ব্রডকাস্ট পাঠানো হয়নি।

---

## ১. চূড়ান্ত রায় (Final Verdict)

> ### **NOT READY FOR PRODUCTION (সিকিউরিটি ও অ্যাডমিন কোর অনেক শক্ত, তবে ১টি High ভ্যালিডেশন বাগ ও কয়েকটি Medium ইস্যু ফিক্স করা দরকার)**
>
> **ফিক্স অর্ডার অনুযায়ী ব্লকারগুলো:**
> 1. **[High]** `/admin/coupons`-এ Percentage কুপনে **`101%` (`> 100%`) গ্রহণ করছে** (**ADM-BUG-1**)।
> 2. **[Medium — Security/Privacy]** `/admin/authors/1`-এ `Admin` রোলের কাছে **`bKash Payout Number` আনমাস্কড (`01700000003`)** দেখাচ্ছে (**ADM-SEC-1**)।
> 3. **[Medium]** `Categories`, `CMS Pages` ও `Homepage Banners`-এ **Delete অ্যাকশন নেই** (তাই in-use category delete guard-ও নেই) (**ADM-BUG-2**)।
> 4. **[Medium]** `/admin/print-orders`, `/admin/author-promotions` ও `/admin/reviews` (১টি রো)-তে **`Book` কলাম খালি** দেখাচ্ছে (**ADM-BUG-3**)।

---

## ২. সম্পূর্ণ পেজ ও অ্যাকশন ইনভেন্টরি (Pass / Fail / Not tested)

| মেনু গ্রুপ | পেজ / রুট | অ্যাকশন / চেক | স্ট্যাটাস | মন্তব্য |
| --- | --- | --- | :---: | --- |
| **Auth** | `/admin/login` | ভুল পাসওয়ার্ড, সঠিক লগইন, `/admin` রিডাইরেক্ট | **Pass** | পরিষ্কার এরর মেসেজ, কোনো স্ট্যাক ট্রেস নেই |
| **Auth** | `/admin/profile` | Optional TOTP 2FA UI | **Pass** | Disabled, `Set up` বাটন সচল (চালু করা হয়নি) |
| **Auth** | Logout → Browser Back | `bfcache` ও `Cache-Control: no-store` | **Pass** | সরাসরি `/admin/login`-এ পাঠায় |
| **Auth** | লগইন রেট লিমিট ও সেশন এক্সপায়ারি | ৫+ ভুল চেষ্টায় লকআউট / সেশন টাইমআউট | **Not tested** | লাইভ অ্যাকাউন্ট লকআউট এড়াতে ১টি ভুল পাসওয়ার্ড চেক করা হয়েছে |
| **Ungrouped** | `/admin` (Dashboard) | সব KPI কার্ড ও ক্রস-চেক | **Pass (নোটসহ)** | সংখ্যাগুলো মিলেছে, কিন্তু সাবটাইটেলে `6` পেমেন্ট/`1` `Cod_confirmed`/`1` `Replied` উল্লেখ নেই (**ADM-BUG-5**) |
| **Operations** | `/admin/authors` ও `/authors/1` | লিস্ট, ভিউ, পেআউট তথ্য | **Fail (Privacy)** | `bKash Payout Number` আনমাস্কড (`01700000003`) (**ADM-SEC-1**) |
| **Operations** | `/admin/books` | লিস্ট (`184`), সার্চ, Inspect modal | **Pass** | **`UPLOADED PRIVATE FILES (PATHS REDACTED)`** — কোনো raw R2 পাথ লিক নেই |
| **Operations** | `/admin/author-promotions` | লিস্ট (`3`) | **Fail** | ৩/৩ রো-তে **`Book` কলাম খালি** (**ADM-BUG-3**) |
| **Operations** | `/admin/print-orders` | লিস্ট (`1`) | **Fail** | **`Book` কলাম খালি** (**ADM-BUG-3**) |
| **Operations** | `/admin/coupons` | Empty/Negative/Duplicate/Edit/Delete | **Pass** | `min="1"`, ডুপ্লিকেট ব্লক, Delete modal কাজ করে |
| **Operations** | `/admin/coupons` | Boundary **`101%`** (Percentage) | **Fail (High)** | **`101%` সেভ হয়েছে!** `max="100"` ও সার্ভার ভ্যালিডেশন নেই (**ADM-BUG-1**) |
| **Operations** | `/admin/readers` | লিস্ট (`166`), সার্চ (`QA Test Reader`) | **Pass** | রিড-অনলি (Edit/Suspend/Delete নেই; `/admin/reader-directory` `404`) |
| **Content & CMS** | `/admin/categories` | Empty, Duplicate (`fiction`), Create, XSS, Edit | **Pass** | `<script>` নিরাপদভাবে এস্কেপড (Admin ও পাবলিক উভয়েই) |
| **Content & CMS** | `/admin/categories` | **Delete & In-use delete guard** | **Fail (Missing)** | কোনো Delete বাটন বা বুলক ডিলিট নেই (**ADM-BUG-2**) |
| **Content & CMS** | `/admin/banners` | Inactive Create, XSS, `/` হাইড চেক | **Pass** | পাবলিক `/` পেজে দেখায় না |
| **Content & CMS** | `/admin/banners` | **Delete অ্যাকশন** | **Fail (Missing)** | কোনো Delete বাটন নেই (**ADM-BUG-2**) |
| **Content & CMS** | `/admin/pages` | Create, বাংলা, XSS, Edit | **Pass** | নিরাপদভাবে এস্কেপড |
| **Content & CMS** | `/admin/pages` | **Delete অ্যাকশন** | **Fail (Missing)** | কোনো Delete বাটন নেই (**ADM-BUG-2**) |
| **Finance** | `/admin/payments` | লিস্ট (`10`), রিস্ক ফ্ল্যাগ, ব্যাজ (`6`) | **Pass** | `Clean`, `AMOUNT MISMATCH`, `DUP TrxID (1)` সঠিক |
| **Finance** | `/admin/orders` | লিস্ট (`11`), Coupon, Status | **Fail (Polish)** | কাঁচা **`Cod_confirmed`** লেবেল দেখায় (**ADM-BUG-4**) |
| **Finance** | `/admin/author-payouts` | Read-only চেক (`0` rows) | **Pass** | Approve/Mark-Paid বাটন ও Actions কলাম নেই *(row-level: `Not tested` — টেবিল খালি)* |
| **Finance** | `/admin/subscriptions` (`3`) ও `/admin/transactions` (`0`) | লিস্ট ও খালি স্টেট | **Pass** | পরিষ্কার রেন্ডার |
| **Support** | `/admin/reports` (`1`) ও `/admin/escalations` (`0`) | `[QA-TEST]` Report #1 ও 48h SLA | **Pass** | `28 h left`, `Open` |
| **Support** | `/admin/reviews` (`2`) | `[QA-TEST]` রিভিউ ও Book কলাম | **Pass (নোটসহ)** | ২য় রো (`[TEST] Reader 4`)-তে Book খালি |
| **Support** | `/admin/support-tickets` (`3`) | `SUP-20261227-P5QKQ` ভিউ | **Pass (নোটসহ)** | `Reader Account` ফিল্ডে নামের বদলে `163` ID (**ADM-BUG-6**) |
| **Support** | `/admin/faqs` | Create, Live `/en/help` & `/bn/help`, XSS, Edit, Delete | **Pass** | XSS এস্কেপড; Delete modal ও রিমুভ কাজ করে (নিট: `"No FAQs Manager"`) |
| **Support** | `/admin/sms-broadcast` | শুধু UI পরিদর্শন (**কিছু পাঠানো হয়নি**) | **Pass** | Android Gateway `ONLINE (996 SMS)` |
| **Super Admin Only** | `/admin/users`, `/roles`, `/devices`, `/audit-logs`, `/settings`, `/pool`, `/ai-features`, `/sms-gateway`, `/backups`, `/exports/orders`, `/exports/payouts` | `Admin` রোলে ব্লক চেক | **Pass** | **১১/১১ রুট `403 Forbidden`** |
| **Guest Probes** | ৩৫টি Admin রুট + `POST`/`DELETE` + ৮টি debug/sensitive পাথ | Unauthenticated ও CSRF চেক | **Pass** | `302` / `404` / `405`, `/.env` → `403`, `/telescope`/`/horizon`/`/_debugbar` → `404` |
| **UI & Perf** | `1280px`, `768px`, `375px`, EN/BN, `TTFB 150–277ms`, `load 352–855ms` | ওভারফ্লো, কনসোল এরর, বাংলা | **Pass** | `0` ওভারফ্লো, `0` অপ্রত্যাশিত JS এরর (নিট: বাংলা পেমেন্ট ব্যাজ `6`) |

---

## ৩. সিকিউরিটি ফাইন্ডিংস (আলাদা সেকশন)

- **সফল সিকিউরিটি চেকসমূহ:**
  - সব ১১টি Super Admin রুট ও এক্সপোর্ট (`users`, `roles`, `devices`, `audit-logs`, `settings`, `pool`, `ai-features`, `sms-gateway`, `backups`, `exports/orders`, `exports/payouts`) `Admin` রোলের জন্য **`403`**।
  - Book Inspect modal-এ raw R2 পাথ সম্পূর্ণ redacted (`PATHS REDACTED`)।
  - Categories, FAQs, CMS Pages, Banners-এ `<script>alert('xss')</script>` সর্বত্র নিরাপদভাবে HTML-এস্কেপড।
  - CSRF `_token`, Livewire `data-csrf`, `Cache-Control: no-store`, `HSTS`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Secure`/`HttpOnly`/`SameSite=Lax` কুকি সব নিশ্চিত।
  - `/.env` → `403`; `/telescope`, `/horizon`, `/_debugbar/open`, `/storage/logs/laravel.log`, `/composer.json`, `/phpinfo.php`, `/adminer.php` → সব `404`।
- **সিকিউরিটি / প্রাইভেসি ফাইন্ডিং:**
  - **ADM-SEC-1 [Medium]:** `/admin/authors/1`-এ `Admin` রোলের কাছে `bKash Payout Number` (`01700000003`) আনমাস্কড দেখানো হচ্ছে — নীতিমালা অনুযায়ী Super Admin ছাড়া অন্য রোলে মাস্ক করা উচিত কি না যাচাই করুন।

---

## ৪. বাগ তালিকা (Severity অনুযায়ী)

1. **ADM-BUG-1 [High] — Percentage কুপনে `> 100%` (`101%`) গ্রহণ করে:** `/admin/coupons/create` ও `/edit`-এ `Type = Percentage (%)` দিয়ে `101` সাবমিট করলে কোনো ক্লায়েন্ট (`max="100"`) বা সার্ভার এরর ছাড়াই সেভ হয়।
2. **ADM-BUG-2 [Medium] — ৩টি Filament রিসোর্সে Delete অ্যাকশন নেই:** `/admin/categories`, `/admin/pages`, `/admin/banners` — কোনোটিতেই Delete বাটন বা বুলক ডিলিট নেই (তাই Categories-এ in-use delete guard-ও নেই)।
3. **ADM-BUG-3 [Medium] — খালি `Book` কলাম:** `/admin/print-orders` (১/১ রো), `/admin/author-promotions` (৩/৩ রো), এবং `/admin/reviews` (১/২ রো)-তে বইয়ের নাম খালি দেখাচ্ছে।
4. **ADM-BUG-4 [Low] — কাঁচা স্ট্যাটাস লেবেল:** `/admin/orders`-এ `LV-20261203-A9UTN0` স্ট্যাটাস `COD Confirmed`-এর বদলে **`Cod_confirmed`** দেখায়।
5. **ADM-BUG-5 [Low] — Dashboard KPI সাবটাইটেল অমিল:** `Pending Review Queue = 10` (`0 books · 3 authors · 1 reports` — `6` পেমেন্টের উল্লেখ নেই); `Orders` (`2 paid · 8 pending · 0 refunded` — `1` `Cod_confirmed` বাদ পড়েছে); `Support Tickets`-এ `1` `Replied` টিকিট দেখায় না।
6. **ADM-BUG-6 [Low] — UX ও i18n নিট:** `/admin/support-tickets/3`-এ `Reader Account` ফিল্ডে নামের বদলে `163`, `/admin/authors/1`-এ খালি Bank/NID-এ `—` নেই, `/admin/faqs` empty state-এ `"No FAQs Manager"`, এবং বাংলা সাইডবারে পেমেন্ট ব্যাজ `6` (`৬` নয়)।

---

## ৫. অনুপস্থিত ফিচার (Missing)
- Categories, CMS Pages ও Homepage Banners-এ **Delete অ্যাকশন** এবং in-use Category delete guard।
- `/admin/coupons`-এ Percentage কুপনে `max:100` সার্ভার ও ক্লায়েন্ট ভ্যালিডেশন।
- Dashboard KPI কার্ডে সব অর্ডার/টিকিট স্ট্যাটাস (`Cod_confirmed`, `Replied`) ও পেন্ডিং পেমেন্টের স্পষ্ট বিভাজন।

---

## ৬. তৈরিকৃত `QA TEST` ডেটা ও ক্লিনআপ স্ট্যাটাস
- **কোনো সেটিং পরিবর্তন করা হয়নি** (`/admin/settings` `Admin`-এর জন্য `403`)।
- **মুছে ফেলা হয়েছে:**
  - Coupon `QATEST26B` (ID `4`) — UI থেকে ডিলিট করা হয়েছে
  - FAQ `QA TEST FAQ Question?` (ID `2`) — UI থেকে ডিলিট করা হয়েছে (`/en/help` থেকেও মুছে গেছে)
- **DB-তে নিষ্ক্রিয় অবস্থায় রয়ে গেছে (Delete UI না থাকায়):**
  - Category: `QA TEST ক্যাটাগরি` / `qa-test-category-2026` (ID `7`, `Active = No`)
  - CMS Page: `QA TEST Page` / `qa-test-page-2026` (ID `1`, `Published = No`)
  - Banner: `QA TEST Banner` (ID `2`, `Active = No`)

*(ভিডিও রেকর্ডিং: [Run 1](file:///C:/Users/zahid/.gemini/antigravity/brain/4d9f79c4-dadd-4dbb-8726-df13abc4057a/recording.mp4), [Run 2](file:///C:/Users/zahid/.gemini/antigravity/brain/3586645e-48cd-4d74-8ecf-3f8b059764a4/recording.mp4))*
