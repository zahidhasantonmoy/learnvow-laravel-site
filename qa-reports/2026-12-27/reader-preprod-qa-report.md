# LearnVow প্রি-প্রোডাকশন QA রিপোর্ট — Guest ও Reader রোল

- **টার্গেট URL:** `https://vynixcore.top` (সর্বশেষ কমিট `dcb87ec`)
- **তারিখ:** ২০২৬-১২-২৭
- **স্কোপ:** Guest জার্নি (সাইনআপের আগে) + Reader রোল (সম্পূর্ণ এন্ড-টু-এন্ড, isolated Chrome ব্রাউজার)
- **কোড পরিবর্তন:** **না** (শুধু অডিট ও রিপোর্ট; ফিক্স অনুমোদনের পর করা হবে)
- **পেমেন্ট নিরাপত্তা:** কোনো আসল পেমেন্ট/TrxID সাবমিট করা হয়নি, কোনো পেইড অর্ডার শুরু হয়নি, `/become-author` সাবমিট করা হয়নি এবং অ্যাকাউন্ট ডিলিট কনফার্ম করা হয়নি।
- **স্ক্রিনশট নোট:** ব্রাউজার MCP সার্ভারের workspace root সীমাবদ্ধতার কারণে লোকাল ফোল্ডারে PNG স্ক্রিনশট সেভ করা যায়নি। প্রতিটি সেশনের **ভিডিও রেকর্ডিং** এই রিপোর্টের নিচে যুক্ত আছে।

---

## ১. চূড়ান্ত রায় (Final Verdict)

> ### **NOT READY FOR PRODUCTION (প্রোডাকশনের জন্য এখনো প্রস্তুত নয়)**
>
> **২টি Critical ব্লকার** এবং **লঞ্চ-প্রস্তুতির কিছু ঘাটতি** পাওয়া গেছে। বিশেষ করে:
> 1. **BUG-1 (Critical Security):** `/en/books?q=` সার্চ কোয়েরি `<script type="application/ld+json">`-এ `JSON_HEX_TAG` ছাড়া আন-এস্কেপড অবস্থায় বসছে — **Reflected XSS ঝুঁকি** (মোট ১৯টি JSON-LD/JSON স্ক্রিপ্ট ব্লকে একই প্যাটার্ন)।
> 2. **BUG-2 (Critical Functional):** বাংলা PDF বইয়ের রিডার (`/reader/abyakta`) **`Uncaught ReferenceError: toBnDigits is not defined`** এররে ৯৯%-এ ক্র্যাশ করছে — ক্যাটালগের **৩৯টি বাংলা PDF বইই** রিডারে আটকে যাওয়ার ঝুঁকিতে।
> 3. **বাণিজ্যিক লঞ্চ ব্লকার (Missing / Config):** লাইভ ক্যাটালগের **১৮৪/১৮৪টি বইই ফ্রি** (`paid=0`, `audiobook=0`), এবং `/wallet` ও `/subscription`-এ এখনো প্লেসহোল্ডার bKash/Nagad নম্বর **`01700-000000`** দেখানো হচ্ছে।

---

## ২. ফিচার চেকলিস্ট টেবিল (Guest + Reader)

| এরিয়া | ফিচার / URL | স্ট্যাটাস | মন্তব্য |
| --- | --- | :---: | --- |
| **১. Guest** | হোমপেজ `/` (EN) ও `/bn` (BN) | **Pass** | HTTP `200`, `0` কনসোল এরর, `0` ব্রোকেন ইমেজ |
| **১. Guest** | ক্যাটালগ ব্রাউজ `/en/books`, `?filter=free`, `?filter=subscription` | **Pass** | তিনটিতেই HTTP `200`; তবে দুটি ফিল্টারেই ১৮৪টি বই দেখায় |
| **১. Guest** | সার্চ — ইংরেজি (`Dickens`) ও বাংলা (`গল্প`) | **Pass** | `Dickens` → ৪টি বই; `গল্প` → ৩৪টি বই |
| **১. Guest** | বইয়ের বিস্তারিত ও লাইসেন্স (`/en/books/a-christmas-carol`, `/license`) | **Pass** | HTTP `200`, পরিষ্কার JSON-LD (`Book`, `BreadcrumbList`) |
| **১. Guest** | লেখক, ক্লাব, ব্লগ, হেল্প, লিগ্যাল, `/faq` (`301` → `/help`) | **Pass** | সব রুট HTTP `200`/`301` |
| **১. Guest** | ভাষা টগল (`EN` ↔ `বাংলা`) | **Pass** | ঠিকমতো `/bn`-এ সুইচ হয় |
| **১. Guest** | সংখ্যা টগল (`123` ↔ `১২৩`) | **Fail** | ডাইনামিক কাউন্ট (`৯৩`, `৩৭`) বদলায়, কিন্তু `/` পেজের হার্ডকোডেড `৳99`/`৳0` ইংরেজিতেই থাকে (**BUG-6**) |
| **১. Guest** | Guest রিডার (`/reader/a-christmas-carol`) | **Pass** | PDF.js ঠিকমতো লোড হয়, গেটেড অ্যাকশনে ইন-প্লেস লগইন প্রম্পট দেখায় |
| **১. Guest** | লগইন ছাড়া প্রাইভেট পেজ ব্লক (২৩/২৩ রুট + `/api/v1/me`) | **Pass** | সব ওয়েব রুট `302` (লগইনে রিডাইরেক্ট), `/api/v1/me` → `401` JSON |
| **২. Auth** | সাইনআপ ভ্যালিডেশন (খালি, ভুল ইমেইল, ৭-অক্ষরের পাসওয়ার্ড) | **Pass** | HTML5 ও সার্ভার ভ্যালিডেশন কাজ করে |
| **২. Auth** | সাইনআপ — mismatched password confirmation | **Fail** | সার্ভার এরর দেয়, কিন্তু অ্যাক্টিভ ট্যাব **Register** থেকে **Email**-এ রিসেট হয় (**BUG-4**) |
| **২. Auth** | নতুন অ্যাকাউন্ট তৈরি (`QA Test Reader`) → `/email/verify` | **Pass** | HTTP `200`, অ্যাম্বার আনভেরিফাইড ব্যানার সব পেজে দেখায় |
| **২. Auth** | ইমেইল ভেরিফিকেশন — ভুল ৬-ডিজিট কোড ও Resend বাটন | **Pass** | ভুল কোড রিজেক্ট করে ও Resend নিশ্চিত করে |
| **২. Auth** | ইমেইল ভেরিফিকেশন — আসল ৬-ডিজিট কোড দিয়ে কনফার্মেশন | **Not tested** | এক্সটার্নাল ইনবক্সে অ্যাক্সেস নেই (কোড পাওয়া যায়নি) |
| **২. Auth** | ডুপ্লিকেট ইমেইল সাইনআপ | **Pass** | পরিষ্কার এরর দেয় (তবে **BUG-4**-এর মতো Email ট্যাবে সুইচ করে) |
| **২. Auth** | ভুল পাসওয়ার্ড লগইন ও সঠিক লগইন (`?redirect=%2Fwishlist`) | **Pass** | ভুল পাসওয়ার্ডে এরর; সঠিক লগইনে `/wishlist`-এ রিডাইরেক্ট |
| **২. Auth** | লগআউট ও Browser Back (`bfcache`) | **Pass** | Back চাপলে `/login`-এ পাঠায়, প্রাইভেট ডেটা লিক হয় না |
| **২. Auth** | Forgot Password (`/forgot-password`) ভ্যালিডেশন | **Pass** | খালি ও ভুল ইমেইল ব্লক করে |
| **২. Auth** | Forgot Password — আসল রিসেট ইমেইল ও নতুন পাসওয়ার্ড সেট | **Not tested** | এক্সটার্নাল ইনবক্সে অ্যাক্সেস নেই |
| **২. Auth** | Phone + OTP ভ্যালিডেশন (`12345`) | **Pass** | সার্ভার এরর দেয় (`at least 10 characters`) |
| **২. Auth** | Phone + OTP লাইভ SMS লগইন | **Not tested** | টেস্ট ফোন নম্বর ও SMS ইনবক্স নেই |
| **২. Auth** | Google Social Login রিডাইরেক্ট | **Pass** | `accounts.google.com`-এ সঠিক OAuth প্যারামিটারসহ রিডাইরেক্ট করে |
| **২. Auth** | Google Social Login সম্পূর্ণ সাইন-ইন | **Not tested** | Google টেস্ট অ্যাকাউন্ট লগইন করা হয়নি |
| **৩. Reader** | `/library`, `/my-library`, `/offline-library` | **Pass** | HTTP `200`, পরিষ্কার খালি স্টেট ও নেভিগেশন |
| **৩. Reader** | ইংরেজি PDF.js রিডার (`/reader/a-christmas-carol`) | **Pass** | ১২৬ পৃষ্ঠা লোড, পেজ জাম্প, থিম, ব্রাইটনেস, বুকমার্ক ও প্রোগ্রেস সেভ/রিফ্রেশে স্থায়ী |
| **৩. Reader** | **বাংলা PDF.js রিডার (`/reader/abyakta`)** | **Fail** | **Critical:** `toBnDigits is not defined` এররে `99%`-এ ক্র্যাশ (**BUG-2**) |
| **৩. Reader** | রিডার নোটবুক (`/reader/a-christmas-carol/notebook`) | **Pass** | পেজ `5/126 (4%)` ও বুকমার্ক দেখায় |
| **৩. Reader** | PDF রিডারে In-book search / বাংলা ডিকশনারি / TTS Listen | **Not tested** | PDF.js টুলবারে এগুলো এক্সপোজড নেই (**Missing** তালিকায় উল্লেখ আছে) |
| **৩. Reader** | Audiobook প্লেয়ার (`/audiobook/a-christmas-carol`) | **Not tested** | `404` — ক্যাটালগে কোনো অডিওবুক নেই (`audiobook=0`) |
| **৩. Reader** | Wishlist টগল ও `/wishlist` | **Pass** | যোগ ও রিলোডে স্থায়ী (কপি নিট: `✕ Saved in Wishlist`) |
| **৩. Reader** | Follow Author (`/en/authors/charles-dickens`) | **Pass** | ফলো কাউন্ট `0 → 1` ও স্থায়ী |
| **৩. Reader** | Book Review (বাংলা + ইংরেজি) | **Pass** | ৫★ রিভিউ পাবলিশড ও রেটিং আপডেট হয়েছে |
| **৩. Reader** | Collections / Shelves (`/collections`) | **Pass** | তৈরি ও বই যোগ কাজ করে; XSS এস্কেপড (নিট: `Delete Shelf` বাটন নেই) |
| **৩. Reader** | Reading Circles (`/clubs`) | **Pass** | ক্লাব তৈরি ও বাংলা পোস্ট স্থায়ী |
| **৩. Reader** | Reading Stats & Goals (`/reading-stats`) | **Pass** | গোল আপডেট (`30 min/day`, `2/wk`, `24/yr`) সেভ হয়েছে |
| **৩. Reader** | Vocabulary ও Flashcard Quiz (`/vocabulary`, `/vocabulary/quiz`) | **Pass** | শব্দ যোগ ও কুইজ উত্তর কাজ করে |
| **৩. Reader** | Notifications (`/notifications`) | **Pass** | খালি স্টেট পরিষ্কার |
| **৩. Reader** | Referrals (`/referrals`) | **Pass** | কোড `LVREF-BIZASR` ও লিংক দেখায় (নিট: Copy বাটন নেই) |
| **৩. Reader** | Profile (`/account/profile`) — বাংলা নাম ও Delete modal | **Pass** | বাংলা Unicode সেভ ও রিভার্ট হয়েছে; Delete-এ `DELETE` টাইপ করতে হয় (কনফার্ম করা হয়নি) |
| **৩. Reader** | Devices (`/account/devices`) | **Pass** | `2 of 3 active devices used`, `This device` চিহ্নিত |
| **৩. Reader** | Support Ticket তৈরি ও রিপ্লাই (`/support`) | **Pass** | `SUP-20261227-P5QKQ` তৈরি ও বাংলা রিপ্লাই স্থায়ী |
| **৩. Reader** | Abuse/Quality Report (`/reports/create` → `/reports`) | **Pass** | `Report #1` `Open` ও 48h SLA সহ দেখায় (নিট: ফ্ল্যাশ মেসেজ নেই) |
| **৩. Reader** | Wallet (`/wallet`), Subscription (`/subscription`), Orders (`/orders`) | **Pass** | UI পরিষ্কার; `Account Balance`/`অ্যাকাউন্ট ব্যালেন্স` লেবেল সঠিক (পেমেন্ট সাবমিট করা হয়নি; প্লেসহোল্ডার নম্বর `01700-000000` আছে) |
| **৩. Reader** | পেইড বই চেকআউট ও TrxID পেমেন্ট ফ্লো | **Not tested** | ক্যাটালগে `0`টি পেইড বই আছে ও আসল পেমেন্ট নিষিদ্ধ |
| **৩. Reader** | Gift Redeem (`/gifts/redeem`) — ইনভ্যালিড কোড | **Pass** | পরিষ্কার এরর মেসেজ দেয় |
| **৩. Reader** | Print Orders (`/print-orders`) / `/books/a-christmas-carol/print` | **Pass / Not tested** | `/print-orders` → `200`; `/books/a-christmas-carol/print` → `404` (বইটিতে POD সক্রিয় নয়) |
| **৩. Reader** | Become Author (`/become-author`) | **Pass** | ফর্ম লোড হয় (`200`), সাবমিট করা হয়নি |
| **৪. Edge Cases** | ৪০০-অক্ষরের সার্চ, বাংলা স্পেশাল ক্যারেক্টার, Collection-এ XSS | **Pass** | HTTP `200`, Collection বর্ণনায় XSS নিরাপদভাবে এস্কেপড |
| **৪. Edge Cases** | সার্চ কোয়েরিতে XSS (`/en/books?q=<script>...`) | **Fail** | **Critical:** JSON-LD ব্লকে `<script>` আন-এস্কেপড (**BUG-1**) |
| **৪. Edge Cases** | সেশন এক্সপায়ারি (কুকি ইনভ্যালিড করে ফর্ম সাবমিট) | **Not tested** | আলাদা এক্সপায়ার্ড-কুকি ফর্ম টেস্টের বদলে `/print-partner/login` সাইড-ইফেক্টে সেশন ইনভ্যালিড হতে দেখা গেছে (**BUG-3**) |
| **৫. Access Control** | Author / Admin / Super Admin / Print Partner রুট (১৫টি রুট) | **Pass** | সবগুলোতেই `403 Forbidden` |
| **৫. Access Control** | IDOR (`/orders/1`, `/invoice`, API order/ticket, `/print-pdfs/1/download`) | **Pass** | `403` / `404`, অন্য ইউজারের কোনো ডেটা লিক হয়নি |
| **৫. Access Control** | রিডার লগইন থাকা অবস্থায় `/print-partner/login` ভিজিট | **Fail** | সক্রিয় রিডার সেশন লগআউট/ইনভ্যালিড হয়ে যায় (**BUG-3**) |
| **৬. UI/Responsive** | Desktop (`1280px`), Tablet (`768px`), Mobile (`375px`) | **Pass** | `scrollWidth <= innerWidth`, কোনো ওভারফ্লো/ব্রোকেন ইমেজ নেই |
| **৬. UI/Responsive** | বাংলা ভাষা (`/bn/books`, `/bn/support`, `/bn/my-library`) | **Pass** | সঠিক বাংলা ও **০টি** অনানুষ্ঠানিক `তুমি`/`তোমার` সর্বনাম |
| **৬. UI/Responsive** | সাইট-ওয়াইড Dark Mode | **Not tested** | সাইট-ওয়াইড টগল নেই (**Missing** তালিকায় উল্লেখ আছে) |
| **৭. Perf & Errors** | পেজ লোড গতি (`TTFB 74–256ms`, `load 129–508ms`) | **Pass** | খুব দ্রুত; কোনো `500` এরর বা ডিবাগ ট্রেস নেই |
| **৮. Prod Basics** | HTTPS `301`, HSTS, CSP, `X-Frame-Options`, `nosniff`, Cookie Flags, SEO, `robots.txt`, `sitemap.xml`, `/.env` (`403`), Custom `404` | **Pass** | সবগুলো প্রোডাকশন মানদণ্ড পূরণ করেছে |

---

## ৩. বাগ তালিকা (Severity অনুযায়ী)

### BUG-1 — **Critical (Security):** সার্চ কোয়েরির মাধ্যমে JSON-LD-এ Reflected XSS
- **পেজ URL:** `https://vynixcore.top/en/books?q=<script>alert('xss')</script>`
- **রুট কজ:** [browse.blade.php](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/laravel/resources/views/catalog/browse.blade.php#L71)-সহ ১২টি Blade ফাইলের মোট **১৯টি** `<script type="application/ld+json">` / `application/json` ব্লকে `json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)` ব্যবহার করা হয়েছে — **`JSON_HEX_TAG` নেই**।
- **পুনরুৎপাদন ধাপ:** `/en/books?q=%3Cscript%3Ealert(%27xss%27)%3C%2Fscript%3E` খুলুন এবং HTML source দেখুন।
- **প্রত্যাশিত ফলাফল:** `<` ও `>` `\u003C` / `\u003E` আকারে এস্কেপড থাকবে।
- **প্রকৃত ফলাফল:** আন-এস্কেপড `<script>alert('xss')</script>` সরাসরি JSON-LD `<script>` ট্যাগের ভেতরে আউটপুট হচ্ছে, যা `</script>` দিয়ে ট্যাগ ভেঙে স্ক্রিপ্ট রান করাতে সক্ষম।
- **স্ক্রিনশট/রেকর্ডিং:** স্ক্রিনশট MCP root সীমাবদ্ধতায় সেভ হয়নি; [recording.mp4 (Phase 3–4)](file:///C:/Users/zahid/.gemini/antigravity/brain/e46577b0-0a32-49f9-a693-1180ea2b9f20/recording.mp4)

### BUG-2 — **Critical (Functional):** বাংলা PDF রিডার ক্র্যাশ (`toBnDigits is not defined`)
- **পেজ URL:** `https://vynixcore.top/reader/abyakta`
- **রুট কজ:** [reader.js](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/laravel/resources/js/reader.js#L512-L514)-এ `this.config.language === 'bn'` হলে `toBnDigits(...)` কল করা হয়েছে, কিন্তু ফাংশনটি `reader.js`-এর কোথাও সংজ্ঞায়িত নয়।
- **পুনরুৎপাদন ধাপ:** যেকোনো বাংলা PDF বই (যেমন `/reader/abyakta`) খুলুন।
- **প্রত্যাশিত ফলাফল:** বাংলা সংখ্যায় পেজ নম্বর দেখিয়ে PDF রিডারে স্বাভাবিকভাবে লোড হবে।
- **প্রকৃত ফলাফল:** PDF স্ট্রিম `200`/`206` এলেও UI `Loading PDF… 99%`-এ আটকে গিয়ে `"Unable to load PDF document. Please refresh or try again."` দেখায় এবং কনসোলে `Uncaught ReferenceError: toBnDigits is not defined` আসে।
- **স্ক্রিনশট/রেকর্ডিং:** [recording.mp4 (Phase 3–4)](file:///C:/Users/zahid/.gemini/antigravity/brain/e46577b0-0a32-49f9-a693-1180ea2b9f20/recording.mp4)

### BUG-3 — **Medium (Auth / Session):** `/print-partner/login` খুললে সক্রিয় রিডার সেশন লগআউট হয়ে যায়
- **পেজ URL:** `https://vynixcore.top/print-partner/login`
- **পুনরুৎপাদন ধাপ:** রিডার হিসেবে লগইন থাকা অবস্থায় `/print-partner/login` খুলুন, এরপর `/library` বা `/api/v1/orders/1`-এ যান।
- **প্রত্যাশিত ফলাফল:** রিডারের সেশন অক্ষুণ্ণ থাকবে।
- **প্রকৃত ফলাফল:** রিডার সেশন ইনভ্যালিডেট হয়ে `/api/v1/orders/1` `401` দেয় এবং `/library` `/login`-এ রিডাইরেক্ট করে।
- **স্ক্রিনশট/রেকর্ডিং:** [recording.mp4 (Phase 3–4)](file:///C:/Users/zahid/.gemini/antigravity/brain/e46577b0-0a32-49f9-a693-1180ea2b9f20/recording.mp4)

### BUG-4 — **Medium (UX):** সাইনআপ ভ্যালিডেশন এররের পর Register ট্যাব Email ট্যাবে চলে যায়
- **পেজ URL:** `https://vynixcore.top/en/login?tab=register`
- **রুট কজ:** [login.blade.php](file:///e:/My_Projects/LearnVow/Learnvow%20november%202026/laravel/resources/views/auth/login.blade.php#L10-L15)-এ `old('password_confirmation') !== null` চেক করা হয়েছে, কিন্তু Laravel পাসওয়ার্ড ফিল্ড `old()` থেকে বাদ দেয় — তাই এররের পর `old('email')` দেখে Email ট্যাব খুলে দেয়।
- **পুনরুৎপাদন ধাপ:** Register ট্যাবে পাসওয়ার্ড ও কনফার্ম পাসওয়ার্ড অমিল দিয়ে সাবমিট করুন।
- **প্রত্যাশিত ফলাফল:** এরর মেসেজসহ Register ট্যাবেই থাকবে।
- **প্রকৃত ফলাফল:** এরর মেসেজ আসে ঠিকই, কিন্তু ট্যাব **Email**-এ সুইচ হয়ে যায়।
- **স্ক্রিনশট/রেকর্ডিং:** [recording.mp4 (Phase 2)](file:///C:/Users/zahid/.gemini/antigravity/brain/11105843-f35e-48fd-861b-f9dbeeddc6c7/recording.mp4)

### BUG-5 — **Low (Content Quality):** ফ্রি স্যাম্পল প্রিভিউতে অস্পষ্ট OCR টেক্সট
- **পেজ URL:** `https://vynixcore.top/en/books/a-christmas-carol`
- **প্রকৃত ফলাফল:** `"Free Sample Preview (First Chapter Excerpt)"`-এ `Zhe Riberside School Librarp...`-এর মতো ভাঙা OCR ফ্রন্ট ম্যাটার দেখাচ্ছে।

### BUG-6 — **Low (Localization):** বাংলা সংখ্যা টগল (`১২৩`) হোমপেজের কিছু প্রাইস বদলায় না
- **পেজ URL:** `https://vynixcore.top/`
- **প্রকৃত ফলাফল:** `১২৩` মোডে ডাইনামিক কাউন্ট বাংলা হলেও কিছু হার্ডকোডেড প্রাইস `৳99`, `৳0` ইংরেজি সংখ্যায় থাকে।

### BUG-7 — **Low (UX / Copy):** ছোট UI ও লিংক পোলিশ
- `/` পেজের `Start 7-Day Free Trial` বাটন `/login`-এ যায় (`/en/login?tab=register` নয়)।
- `/` পেজের `Trending Now` ও পরের শেল্ফে একই ৬টি `"A..."` বই দেখায়।
- `/en/books/adarsha-hindu-hotela` EN লোকেলে transliterated টাইটেল দেখায়।
- `/collections`: `"1 books"` (সিঙ্গুলার/প্লুরাল) এবং `Delete Shelf` বাটন নেই।
- `/wishlist`: রিমুভ বাটনের লেখা `"✕ Saved in Wishlist"` (হওয়া উচিত `"Remove from Wishlist"`)।
- `/referrals`: ইনভাইট লিংকের পাশে এক-ক্লিক Copy বাটন নেই।
- `/reports/create`: সাবমিট করার পর দৃশ্যমান সাকসেস ফ্ল্যাশ মেসেজ নেই (যদিও `/reports`-এ সেভ হয়)।
- `/wallet`: ইমেইল ও ফোন আনভেরিফাইড থাকা অবস্থায়ও টপ-আপ TrxID ফর্ম সক্রিয় দেখায়।

---

## ৪. অনুপস্থিত ফিচার (Missing for Production)

1. **লাইভ পেইড বই ও অডিওবুক নেই:** ১৮৪/১৮৪টি বইই ফ্রি (`paid=0`, `audiobook=0`), ফলে আসল পেমেন্ট/সাবস্ক্রিপশন ভ্যালু ও অডিওবুক প্রোডাকশনে টেস্ট/ব্যবহার করা যাচ্ছে না।
2. **আসল bKash/Nagad মার্চেন্ট নম্বর সেট হয়নি:** `/wallet` ও `/subscription`-এ এখনো প্লেসহোল্ডার `01700-000000` দেখানো হচ্ছে।
3. **সাইট-ওয়াইড Dark Mode টগল নেই** (শুধু রিডারের ভেতরে Night থিম আছে)।
4. **Auth ফর্মে CAPTCHA / Bot Protection নেই** (Cloudflare Turnstile বা সমতুল্য)।
5. **PDF.js রিডারে In-book Search, বাংলা ডিকশনারি ও TTS Listen কন্ট্রোল এক্সপোজড নেই।**
6. **Collection/Shelf ডিলিট করার বাটন ও Referral এক-ক্লিক Copy বাটন নেই।**

---

## ৫. তৈরিকৃত টেস্ট অ্যাকাউন্ট ও ডেটা (রিমুভ করার জন্য)

- **টেস্ট অ্যাকাউন্ট:** `QA Test Reader` — `qa.reader.20261227@learnvow.test` (রোল: `reader`, ইমেইল ও ফোন আনভেরিফাইড)
- **তৈরিকৃত `[QA-TEST]` ডেটা:**
  1. **Bookmark ও Reading Progress:** `A Christmas Carol` — Page 5 (`5/126`)
  2. **Wishlist:** `A Christmas Carol`
  3. **Follow Author:** `Charles Dickens`
  4. **Book Review:** `A Christmas Carol` — 5★, `[QA-TEST] Classic review` / `[QA-TEST] চমৎকার ক্লাসিক বই — QA review`
  5. **Collection / Shelf:** `[QA-TEST] বাংলা ও ইংরেজি শেল্ফ` (বর্ণনায় XSS টেস্ট স্ট্রিংসহ)
  6. **Reading Circle:** `[QA-TEST] QA Circle` (`/clubs/qa-test-qa-circle-ae8ju`) + পোস্ট: `[QA-TEST] হ্যালো পাঠকবৃন্দ!`
  7. **Reading Goals:** `30 min/day`, `2 books/week`, `24 books/year`
  8. **Vocabulary:** `[QA-TEST] অঙ্গীকার`
  9. **Support Ticket:** `SUP-20261227-P5QKQ` (`[QA-TEST] Test Support Ticket` + রিপ্লাই `[QA-TEST] ফলো-আপ মেসেজ`)
  10. **Abuse / Quality Report:** `Report #1` (`A Christmas Carol` — `Formatting / Typo / Broken Chapter`)

*(ভিডিও রেকর্ডিংসমূহ: [Guest 1](file:///C:/Users/zahid/.gemini/antigravity/brain/efd7cf35-23b9-4b7b-baa8-26a167475e5f/recording.mp4), [Guest 2](file:///C:/Users/zahid/.gemini/antigravity/brain/efd7cf35-23b9-4b7b-baa8-26a167475e5f/recording_2.mp4), [Auth](file:///C:/Users/zahid/.gemini/antigravity/brain/11105843-f35e-48fd-861b-f9dbeeddc6c7/recording.mp4), [Reader & RBAC](file:///C:/Users/zahid/.gemini/antigravity/brain/e46577b0-0a32-49f9-a693-1180ea2b9f20/recording.mp4))*
