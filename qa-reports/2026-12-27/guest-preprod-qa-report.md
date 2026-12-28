# LearnVow প্রি-প্রোডাকশন QA রিপোর্ট — Guest রোল (শুধু লগইন ছাড়া)

- **টার্গেট URL:** `https://vynixcore.top` (সর্বশেষ কমিট `dd83189`)
- **তারিখ:** ২০২৬-১২-২৮
- **ব্রাউজার কনটেক্সট:** ফ্রেশ isolated incognito কনটেক্সট (`guest-preprod-qa` — কোনো পূর্বের সেশন, কুকি বা ক্যাশ নেই)
- **কোড পরিবর্তন:** **না** (শুধু অডিট ও রিপোর্ট; ফিক্স অনুমোদনের পর করা হবে)
- **পেমেন্ট / অ্যাটাক নিরাপত্তা:** কোনো আসল পেমেন্ট, অ্যাটাক বা বাল্ক লোড টেস্ট করা হয়নি।
- **স্ক্রিনশট নোট:** ব্রাউজার MCP সার্ভারের workspace root সীমাবদ্ধতার কারণে আলাদা PNG স্ক্রিনশট সেভ হয়নি; প্রতিটি সেশনের **ভিডিও রেকর্ডিং** নিচে যুক্ত আছে।

---

## ১. চূড়ান্ত রায় (Final Verdict)

> ### **CONDITIONALLY NOT READY (বাণিজ্যিক লঞ্চের জন্য এখনো প্রস্তুত নয় — তবে কোনো Critical বা High সিকিউরিটি/ক্র্যাশ বাগ নেই)**
>
> **Guest অভিজ্ঞতা কারিগরিভাবে অনেকটাই শক্তিশালী** (`0` Critical/High বাগ, `41/41` প্রাইভেট রুট ব্লক, `0` JS কনসোল এরর, `0` ব্রোকেন ইমেজ, XSS ও বাংলা PDF ক্র্যাশ সম্পূর্ণ ফিক্সড)। তবে পাবলিক লঞ্চের আগে নিচের **ব্লকারগুলো** সমাধান করা উচিত:
> 1. **ক্যাটালগে পেইড বই নেই (`0`টি)** → হোমপেজের **`Bestsellers`** শেল্ফটি একদম খালি দেখাচ্ছে (**BUG #2**) এবং `/en/books?filter=paid`-এ `0`টি বই আসছে।
> 2. **`/about` ও `/contact` (কন্টাক্ট ফর্ম) নেই** — দুটোতেই **`404`** আসে; পাবলিক রিডিং প্ল্যাটফর্মে নতুন ভিজিটরের আস্থার জন্য জরুরি।
> 3. **`/favicon.ico` খালি (`0 bytes`)** — ব্রাউজার ট্যাবে ব্র্যান্ড আইকন দেখায় না (**BUG #8**)।
> 4. **লেফটওভার QA টেস্ট ডেটা** — `/en/clubs`-এ গেস্টদের কাছে `[QA-TEST] QA Circle` (`QA Test Reader`) দৃশ্যমান (**BUG #9**)।

---

## ২. ১০টি টেস্ট এরিয়ার চেকলিস্ট টেবিল

| এরিয়া | ফিচার / URL | স্ট্যাটাস | মন্তব্য |
| --- | --- | :---: | --- |
| **১. First Impression** | হোমপেজ `/` ও `/bn`, উদ্দেশ্য স্পষ্টতা, Quiet Daylight UI | **Pass** | H1, সার্চ, CTA ও ব্র্যান্ডিং পরিষ্কার; `0` JS এরর |
| **১. First Impression** | হেডার নেভিগেশন ও ৪-কলাম ফুটার (১৫ লিংক) | **Pass** | সব লিংক সচল ও পরিষ্কার |
| **১. First Impression** | ভাষা টগল (`EN` ↔ `বাংলা`) ও আনুষ্ঠানিক `আপনি` সর্বনাম | **Pass** | `/bn`-এ পরিষ্কার বাংলা, `০`টি `তুমি`/`তুই` |
| **১. First Impression** | সংখ্যা টগল (`123` ↔ `১২৩`) | **Fail** | আংশিক রূপান্তর — `/` পেজে `["৳99","৳৯৯","৳0","৳৯৯","৳99"]` (**BUG #1**) |
| **১. First Impression** | হোম শেল্ফ (`Trending`, `New This Week`, `Free Books`) | **Pass** | প্রতিটি শেল্ফে ৬টি **আলাদা** বই (`0` ডুপ্লিকেট) |
| **১. First Impression** | হোম শেল্ফ (`Bestsellers`) | **Fail** | শিরোনাম ও `View all →` দেখালেও **০টি বই কার্ড** (**BUG #2**) |
| **২. Discovery** | ক্যাটালগ (`/en/books`, `/bn/books`) ও ক্যাটাগরি (`/fiction`, `/academic`, `/self-help`) | **Pass** | প্রতিটিতে HTTP `200`, ১২টি কার্ড |
| **২. Discovery** | সার্চ (ইংরেজি `Dickens`, বাংলা `গল্প`, খালি রেজাল্ট) | **Pass** | `Dickens` → ৪, `গল্প` → ১২, `zzzznonexistentbook999` → পরিষ্কার empty-state UX |
| **২. Discovery** | ফিল্টার (`free`, `subscription`) ও সর্টিং (`popularity`, `newest`, `rating`, `title_az`) ও পেজিনেশন (`?page=2`) | **Pass** | সবই HTTP `200` ও ঠিকমতো কাজ করে |
| **২. Discovery** | ফিল্টার (`filter=paid`) | **Fail** | `0`টি বই (ক্যাটালগে কোনো পেইড বই নেই — **BUG #2**) |
| **২. Discovery** | বইয়ের বিস্তারিত, লাইসেন্স, লেখক, ক্লাব ও ব্লগ পোস্ট | **Pass** | সবগুলো HTTP `200` (`/bn/books/abyakta`-তে `239` ইংরেজি সংখ্যা — **BUG #7**) |
| **২. Discovery** | Guest রিডার (`/reader/a-christmas-carol`, `/reader/abyakta`) | **Pass** | উভয়ই `200`, `0` এরর, Dictionary বাটন আছে (বাংলা রিডার UI ক্রোমে কিছু ইংরেজি লেবেল — **BUG #7**) |
| **৩. Gated Features** | হেডার `Start Free`/`Log in` ও রিডার `Log in / Start Free` | **Pass** | `?redirect=` সংরক্ষিত থাকে |
| **৩. Gated Features** | `Sign in to Follow Author` (`/en/authors/charles-dickens`) | **Fail** | `/login`-এ যায় — `/en/` লোকেল ও `?redirect=` বাদ পড়ছে (**BUG #3**) |
| **৩. Gated Features** | `Create Free Account to Read` (বইয়ের পেজ) ও `Start 7-Day Free Trial` (`/`) | **Fail** | প্রথমটিতে `&tab=register` নেই (**BUG #4**); দ্বিতীয়টিতে `?redirect=` নেই (**BUG #5**) |
| **৩. Gated Features** | গেস্টদের জন্য Wishlist/Review ও Club Join প্রম্পট | **Not tested** | গেস্ট অবস্থায় এই বাটন/প্রম্পটগুলো UI-তে দেখায় না (**Missing**) |
| **৪. Auth Forms** | সাইনআপ ভ্যালিডেশন (খালি, ভুল ইমেইল, `<8` পাসওয়ার্ড, অমিল কনফার্ম, ডুপ্লিকেট ইমেইল) | **Pass** | সব এরর মেসেজ পরিষ্কার এবং **Register ট্যাব অ্যাক্টিভ থাকে** |
| **৪. Auth Forms** | ১টি টেস্ট অ্যাকাউন্ট তৈরি → `/email/verify` রিডাইরেক্ট ও অ্যাম্বার ব্যানার | **Pass** | `qa.guest.20261227@learnvow.test` তৈরি ও `/email/verify`-এ রিডাইরেক্ট |
| **৪. Auth Forms** | ইমেইল ভেরিফিকেশন কোড ইনবক্সে পাওয়া | **Not tested** | `@learnvow.test`-এর ইনবক্স অ্যাক্সেস নেই |
| **৪. Auth Forms** | ভুল পাসওয়ার্ড, সঠিক লগইন রিটার্ন (`?redirect=%2Fen%2Fbooks%2Fa-christmas-carol`), লগআউট | **Pass** | সঠিক লগইনে বইয়ের পেজে ফিরে আসে; লগআউটে `/` |
| **৪. Auth Forms** | Phone OTP ভ্যালিডেশন (`12345`), Google OAuth href, `/forgot-password` ভ্যালিডেশন | **Pass** | সবগুলো পরিষ্কার ভ্যালিডেশন ও সঠিক redirect URL |
| **৪. Auth Forms** | লাইভ SMS OTP ও সম্পূর্ণ Google OAuth সাইন-ইন | **Not tested** | টেস্ট ফোন ও Google অ্যাকাউন্ট নেই |
| **৫. Access Control** | সরাসরি Reader/Author/Admin/Print Partner/API প্রাইভেট URL (৪১টি URL) | **Pass** | **৪১/৪১ ব্লক** (ওয়েব → `302`, API → `401` JSON, নন-এক্সিস্ট্যান্ট PDF → `404`) |
| **৬. Static Pages** | Terms, Privacy, Refund, Copyright, Help, `/faq` (`301`), Royalty, Publishing Guide, Blog | **Pass** | সবগুলো HTTP `200`/`301` |
| **৬. Static Pages** | **About (`/about`, `/en/about`) ও Contact (`/contact`, `/en/contact`) + ফর্ম টেস্ট** | **Not tested** | রুটগুলো **`404`** (সাইটে নেই — **Missing**) |
| **৭. Edge Cases** | ৩৫০-অক্ষরের সার্চ, স্পেশাল ক্যারেক্টার, JSON-LD XSS, বাংলা Unicode সার্চ, কাস্টম `404` | **Pass** | কোনো ক্র্যাশ/XSS/ডিবাগ ট্রেস নেই (`hasRawScriptXss: false`) |
| **৭. Edge Cases** | দ্রুত ডাবল-ক্লিক (Search/Language), Browser Back/Forward ও Hard Refresh | **Not tested** | এই পাসে আলাদা র‍্যাপিড ডাবল-ক্লিক স্টেপ চালানো হয়নি |
| **৮. UI/Responsive** | Desktop (`1280px`) ও Mobile (`375px`) — ৬টি পেজ | **Pass** | `0` ওভারফ্লো, `0` ক্লিপিং, `0` ব্রোকেন ইমেজ |
| **৮. UI/Responsive** | Tablet (`768px`) — `/` ও `/reader/a-christmas-carol` | **Pass** | `0` ওভারফ্লো (বাকি ৪টি পেজ ট্যাবলেটে **`Not tested`**) |
| **৮. UI/Responsive** | সাইট-ওয়াইড Light/Dark mode | **Not tested** | মেইন সাইটে কোনো Dark Mode টগল নেই (**Missing**) |
| **৯. Perf & Errors** | পেজ লোড গতি (`TTFB 94–137ms`, `load 164–1118ms`), `0` JS এরর, `0` failed request | **Pass** | অত্যন্ত দ্রুত ও এরর-মুক্ত |
| **১০. Prod & SEO** | HTTPS `301`, HSTS, CSP, `X-Frame-Options`, `nosniff`, Cookie Flags, SEO Meta, OG Image (`200`), `sitemap.xml`, `robots.txt`, `llms.txt`, `/.env` (`403`) | **Pass** | সব প্রোডাকশন সিকিউরিটি ও SEO হেডার/ফাইল ঠিক আছে |
| **১০. Prod & SEO** | **`favicon.ico`** ও `<link rel="icon">` | **Fail** | `/favicon.ico` **`0 bytes` (খালি)** এবং HTML-এ `<link rel="icon">` নেই (**BUG #8**) |

---

## ৩. বাগ ও ইস্যু তালিকা (Severity অনুযায়ী)

| ID | Severity | পেজ URL | সমস্যা ও পুনরুৎপাদন ধাপ | প্রত্যাশিত ফলাফল | প্রকৃত ফলাফল |
| :--- | :---: | :--- | :--- | :--- | :--- |
| **BUG #1** | **Medium** | `/` | `Digits: ১২৩` টগলে ক্লিক করুন | সব প্রাইস `৳৯৯`, `৳০` হবে | আংশিক রূপান্তর: `["৳99","৳৯৯","৳0","৳৯৯","৳99"]` |
| **BUG #2** | **Medium** | `/`, `/en/books?filter=paid` | হোমপেজের `Bestsellers` সেকশন ও `filter=paid` দেখুন | পেইড বই দেখাবে অথবা খালি হলে সেকশন হাইড থাকবে | `Bestsellers` শিরোনাম থাকলেও **০টি বই কার্ড**; `filter=paid`-এ ০ বই |
| **BUG #3** | **Medium** | `/en/authors/charles-dickens` | গেস্ট অবস্থায় `Sign in to Follow Author` লিংক দেখুন | `/en/login?redirect=%2Fen%2Fauthors%2Fcharles-dickens` | `https://vynixcore.top/login` (`/en/` ও `?redirect=` নেই) |
| **BUG #4** | **Low** | `/en/books/a-christmas-carol`, `/bn/books/abyakta` | `Create Free Account to Read` বাটনের href দেখুন | `/login?redirect=...&tab=register` | `&tab=register` নেই, তাই OTP ট্যাব খোলে |
| **BUG #5** | **Low** | `/` | `Start 7-Day Free Trial` বাটন দেখুন | `?redirect=` সংরক্ষিত থাকবে | `/en/login?tab=register` (`?redirect=` নেই) |
| **BUG #6** | **Low** | `/en/login?tab=register` | Register ট্যাবে যান | রেজিস্ট্রেশন-উপযোগী সাবটাইটেল | স্ট্যাটিক `"Use your phone number for fast, passwordless OTP sign-in..."` দেখায় |
| **BUG #7** | **Low** | `/bn/books/abyakta`, `/reader/abyakta` | বাংলা বই ও রিডার খুলুন | সব সংখ্যা ও ক্রোম বাংলায় | `239 পৃষ্ঠা`, `Back to Book`, `1/239` ইংরেজিতে দেখায় |
| **BUG #8** | **Low** | `/favicon.ico`, `layouts/app.blade.php` | `/favicon.ico` চেক করুন | বৈধ ব্র্যান্ড ফ্যাভিকন ও `<link rel="icon">` | `HTTP 200`, কিন্তু ফাইল **`0 bytes`** এবং `<link rel="icon">` নেই |
| **BUG #9** | **Low** | `/en/clubs` | গেস্ট অবস্থায় রিডিং সার্কেল পেজ দেখুন | পরিষ্কার প্রোডাকশন ডেটা | লেফটওভার **`[QA-TEST] QA Circle`** (`QA Test Reader`) দেখা যাচ্ছে |

*(স্ক্রিনশট MCP root সীমাবদ্ধতায় সেভ হয়নি; রেকর্ডিং লিংক নিচে যুক্ত আছে।)*

---

## ৪. অনুপস্থিত ফিচার (Missing for Public Reading Platform)

1. **`/about` (আমাদের সম্পর্কে)** ও **`/contact` (পাবলিক কন্টাক্ট ফর্ম)** পেজ নেই (দুটোই `404`)।
2. **লাইভ পেইড বই ও অডিওবুক নেই** (`184/184` ফ্রি, `0` অডিওবুক)।
3. **সাইট-ওয়াইড Dark Mode টগল নেই** (শুধু রিডারের ভেতরে Night থিম আছে)।
4. **গেস্টদের জন্য বইয়ের পেজে Wishlist/Review প্রম্পট** এবং **`/en/clubs` লিস্টিংয়ে Join/Create প্রম্পট** নেই।
5. **Auth ফর্মে CAPTCHA / Bot Protection নেই** (Cloudflare Turnstile বা সমতুল্য)।
6. **আসল ব্র্যান্ড Favicon (`favicon.ico` / SVG icon / apple-touch-icon) নেই।**

---

## ৫. তৈরিকৃত টেস্ট অ্যাকাউন্ট (রিমুভ করার জন্য)

- **নাম:** `QA Guest Test`
- **ইমেইল:** `qa.guest.20261227@learnvow.test`
- **রোল/স্টেট:** `reader` (ইমেইল আনভেরিফাইড, অতিরিক্ত কোনো ডেটা তৈরি করা হয়নি)

*(পূর্ববর্তী Reader QA রান থেকে `/en/clubs`-এ থাকা `[QA-TEST] QA Circle` ও `qa.reader.20261227@learnvow.test` অ্যাকাউন্টটিও ক্লিনআপ করে নিন।)*

*(ভিডিও রেকর্ডিং: এই সেশনের রেকর্ডিং নিচের সিস্টেম মেসেজে পাওয়া যাবে।)*
