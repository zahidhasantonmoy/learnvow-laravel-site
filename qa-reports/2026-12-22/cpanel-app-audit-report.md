# LearnVow (`https://vynixcore.top`) ও cPanel পূর্ণাঙ্গ ক্ষমতা ও অডিট রিপোর্ট

- **তারিখ:** ২০২৬-১২-২২ (Asia/Dhaka)
- **পরিবেশ:** লাইভ প্রোডাকশন (`https://vynixcore.top`) + cPanel (`s15bd`, package: `26-ah-budget-5g`)
- **পদ্ধতি:** cPanel সম্পূর্ণ Read-Only পরিদর্শন + Chrome ব্রাউজার E2E টেস্ট + সরাসরি HTTP/API বেঞ্চমার্ক

---

## ১. সারসংক্ষেপ (Executive Summary)
- **সাইনআপ, লগআউট ও পুনরায় লগইন:** **PASS** — নতুন `[QA-TEST]` অ্যাকাউন্ট তৈরি, অটো-লগইন, `/email/verify` রিডাইরেক্ট, লগআউট ও পুনরায় লগইন সম্পূর্ণভাবে কাজ করেছে।
- **পুরো অ্যাপ UI ও নেভিগেশন:** **PASS** — ১১টি মূল রুট Desktop (`1280×800`) ও Mobile (`375×812`) ভিউপোর্টে **0 JS/runtime কনসোল এরর**, **0 ভাঙা ইমেজ**, এবং **0 অনুভূমিক ওভারফ্লো**।
- **সার্ভার স্বাস্থ্য (গত ২৪ ঘণ্টা):** **0 faults** — CPU, RAM, EP, NPROC, IO ও IOPS-এর কোনো সীমা ভাঙেনি।
- **ব্যান্ডউইথ ও স্পিড:** LiteSpeed + Brotli (`br`) চালু। হোমপেজ `/` TTFB `126 ms`, `DOMContentLoaded` `564 ms`, মোট ট্রান্সফার (ক্যাশড/আংশিক) `281.8 KB` (১ম আনক্যাশড সব কভারসহ `~745 KB` — ১ MB-এর নিচে)।
- **প্রধান ৩টি উন্নতির সুযোগ:**
  1. **P1 (সিকিউরিটি):** MySQL ইউজার `caovbldc_lvuser`-এর পাসওয়ার্ড cPanel-এ **`Very Weak (0/100)`** দেখিয়েছে।
  2. **P2 (পারফরম্যান্স):** `/build/assets/app-Bwn9szyo.js`-এ `Cache-Control` হেডার নেই এবং ৪টি `card.webp` কভার `108–175 KB`।
  3. **P2 (স্কেলিং):** cPanel-এ **LiteSpeed Redis Cache Manager** আছে, অথচ বর্তমানে কিউ `database` ড্রাইভারে চলছে।

---

## ২. টেস্ট অ্যাকাউন্টের তথ্য
- **ইমেইল:** `qa.audit.20261222@vynixcore.top` *(নাম: `[QA-TEST] Audit Reader`)*
- **পাসওয়ার্ড:** `qa-reports/2026-12-22/test-accounts-credentials.txt` (git-এর বাইরে সংরক্ষিত)
- **সাইনআপ ফলাফল:** **PASS** — সফলভাবে তৈরি হয়ে `/email/verify`-তে রিডাইরেক্ট ও `Welcome to LearnVow!` নোটিস দেখিয়েছে।
- **লগআউট → পুনরায় লগইন:** **PASS** — `/` থেকে সফলভাবে লগইন হয়ে হেডারে `[QA-TEST] Audit Reader` প্রদর্শিত হয়েছে।

---

## ৩. cPanel স্ট্যাটিস্টিক্স টেবিল (মাপা ফলাফল)

| মেট্রিক | বর্তমান ব্যবহার | সীমা (Limit) | শতকরা | মন্তব্য |
|---|---:|---:|---:|---|
| **Disk Usage** | `746.77 MB` | প্যাকেজ সীমা | — | `learnvow_app/` `320.90 MB`, `public_html/` `31.17 MB`, `repositories/` `12.98 MB` |
| **Database Disk Usage** | `11.33 MB` | `5 GB` | `0.22%` | `caovbldc_learnvow` (১টি MySQL DB) |
| **Physical Memory (RAM)** | `67.78 MB` | `2 GB` | `3.31%` | গত ২৪ ঘণ্টায় গড় `67.6–72.7 MB` |
| **CPU / SPEED Usage** | `0%` | `200%` *(Resource Usage)* | `0%` | গত ২৪ ঘণ্টায় গড় `3%–4%`, `0` fault |
| **Entry Processes (EP)** | `1` | `30` | `3.33%` | একসাথে সর্বোচ্চ ৩০টি ডাইনামিক রিকোয়েস্ট |
| **Number of Processes** | `2` | `100` | `2%` | স্বাভাবিক |
| **I/O Usage** | `0 B/s` | `20 MB/s` | `0%` | গত ২৪ ঘণ্টায় গড় `0.3–24.3 KB/s` |
| **IOPS** | `0` | `1,280` | `0%` | `0` fault |
| **Bandwidth** | `0 B` *(মাসিক রিসেট/গণনা)* | `∞` (আনলিমিটেড) | `0%` | হোস্টিং প্যানেল প্রদর্শিত |
| **Inodes (File Usage)** | *(sidebar-এ প্রদর্শিত নয়)* | — | — | Jupiter থিমে হাইড করা |

### সার্ভার ও PHP কনফিগারেশন
- **সার্ভার / IP / OS:** `s15bd` · `103.191.240.174` · `x86_64 Linux` (Kernel `3.10.0-957.1.3.el7`)
- **cPanel / Apache / DB:** `cPanel 138.0 (build 29)` · `Apache 2.4.71` · `MariaDB 11.8.9-cll-lve` · LiteSpeed
- **PHP (`vynixcore.top`):** **`PHP 8.4 (ea-php84)`** (`memory_limit=768M`, `max_execution_time=300`, `max_input_time=300`, `max_input_vars=5000`, `upload_max_filesize=512M`, `post_max_size=512M`, `display_errors=Off`, `log_errors=On`, `error_log=/home/caovbldc/logs/php.error.log`)
- **SSL/TLS:** `AutoSSL Domain Validated` (১০টি FQDN-এ সক্রিয়), **মেয়াদ:** `March 2, 2027`
- **Error Logs (Apache/suEXEC):** **ফাঁকা** (কোনো সাম্প্রতিক এরর নেই)

---

## ৪. ব্যান্ডউইথ ও স্পিড টেস্টের ফল (মাপা ফলাফল)

| রাউট | HTTP | গড় সময় (৩ বার) | ওয়্যার সাইজ (`br`) | `Cache-Control` |
|---|---:|---:|---:|---|
| `/` | `200` | `165 ms` | `8.2 KB` | `max-age=60, public, stale-while-revalidate=300` |
| `/bn` | `200` | `120 ms` | `9.1 KB` | `max-age=60, public, stale-while-revalidate=300` |
| `/books` | `200` | `101 ms` | `8.2 KB` | `max-age=60, public, stale-while-revalidate=300` |
| `/books/abyakta` | `200` | `87 ms` | `7.9 KB` | `max-age=60, public, stale-while-revalidate=300` |
| `/search?q=abyakta` | `200` | `68 ms` | `5.8 KB` | `max-age=60, public, stale-while-revalidate=300` |
| `/reader/abyakta` | `200` | `149 ms` | `6.1 KB` | `no-cache, private` |
| `/login` | `200` | `83 ms` | `4.4 KB` | `no-cache, private` |
| `/robots.txt` | `200` | `4 ms` | `292 B` | — |
| `/sitemap.xml` | `200` | `99 ms` | `12.8 KB` | `no-cache, private` |

### পূর্ণ ব্রাউজার লোড ও স্ট্যাটিক অ্যাসেট
- **Chrome `/` লোড:** TTFB `126 ms`, DCL `564 ms`, মোট নেভিগেশন `597 ms`, `30`টি রিসোর্স, `281.8 KB` ট্রান্সফার।
- **প্রথমবার আনক্যাশড সব কভারসহ `/`:** `8.2 KB` HTML + `21.7 KB` JS + `13.6 KB` CSS + `~701 KB` ১২টি WebP কভার = **`~745 KB`**।
- **API হেলথ:** `/api/v1/health` (`200`, `72 ms`), `/api/v1/books` (`200`, `80 ms`), `/api/v1/categories` (`200`, `63 ms`), `/api/v1/search` (`200`, `184 ms`), `/api/v1/dictionary` (`200`, `158 ms`), লগইন ছাড়া `/api/v1/me/library` (`401 JSON`, `71 ms`)।

---

## ৫. cPanel ক্যাপাবিলিটি ও লিমিট লিস্ট

| ক্যাটাগরি | ফিচার / সীমা | অবস্থা |
|---|---|---|
| **ডোমেইন ও ইমেইল** | Addon Domains `0/4`, Subdomains `0/∞`, Alias `0/∞`, Email `1/∞`, FTP `0/∞` | সক্রিয় |
| **ডেটাবেস** | MySQL `1/∞` (`11.33 MB / 5 GB`), PostgreSQL `0/∞` (`5 GB`) | সক্রিয় |
| **ক্রন জবস** | `schedule:run` (প্রতি মিনিটে) + `queue:work database --stop-when-empty --max-time=50 --tries=3` (প্রতি মিনিটে, `flock` সহ) | ২টি সক্রিয় |
| **ব্যাকআপ** | `Backup`, `Backup Wizard`, **`JetBackup 5`** (`8`টি ব্যাকআপ, `404.0 MB`) | সক্রিয় |
| **সিকিউরিটি** | `ModSecurity`, `Imunify360`, `IP Blocker`, `Hotlink Protection`, `Let's Encrypt / AutoSSL` | সক্রিয় |
| **ক্যাশ ও রানটাইম** | `LiteSpeed Web Cache Manager`, **`LiteSpeed Redis Cache Manager`**, `Setup Node.js App`, `Setup Python App`, `Terminal / SSH`, `Git™ Version Control` | উপলব্ধ |

---

## ৬. বাগ ও ফিক্স তালিকা (Severity অনুযায়ী)

| Severity | সমস্যা | প্রমাণ / অবস্থান | প্রস্তাবিত সমাধান |
|---|---|---|---|
| **P1 (Security)** | MySQL ইউজার `caovbldc_lvuser`-এর পাসওয়ার্ড **`Very Weak (0/100)`** | cPanel → MySQL Databases | শক্তিশালী র‍্যান্ডম পাসওয়ার্ড সেট করে `learnvow_app/.env` আপডেট করুন। |
| **P2 (Performance)** | `/build/assets/app-Bwn9szyo.js`-এ `Cache-Control` হেডার নেই | HTTP রেসপন্স হেডার চেক | `.htaccess`-এ হ্যাশড `build/assets/*.js` ও `*.css`-এর জন্য `Cache-Control: public, max-age=31536000, immutable` যুক্ত করুন। |
| **P2 (Performance)** | ৪টি `card.webp` কভারের সাইজ তুলনামূলক বড় (`108–175 KB`) | `a-course-of-pure-mathematics` (`175 KB`), `a-christmas-carol` (`149 KB`), `white-fang` (`123 KB`), `youth-and-two-other-stories` (`108 KB`) | কার্ড থাম্বনেইল `card.webp` ~`72–78` কোয়ালিটিতে রিসাইজ/রি-এনকোড করলে হোমপেজ ~`400 KB` হালকা হবে। |
| **P2 (Performance)** | `/sitemap.xml` প্রতিবার `no-cache, private` দিচ্ছে | HTTP হেডার (`99 ms`, `12.8 KB`) | `public, max-age=3600` দিলে ক্রলার লোড কমবে। |
| **P2 (Scaling)** | Redis available থাকা সত্ত্বেও `queue` চলছে `database` ড্রাইভারে | cPanel Cron Jobs | ট্রাফিক বাড়লে `LiteSpeed Redis Cache Manager` চালু করে cache/session/queue Redis-এ নিন। |
| **P3 (Info)** | `Select PHP Version`-এ `native (8.3)` দেখালেও ডোমেইন `vynixcore.top` চলছে `PHP 8.4 (ea-php84)`-এ | MultiPHP Manager | ক্রন ও ওয়েব দুটিই `ea-php84` ব্যবহার করছে — ভালো; শুধু ভবিষ্যতে কনফিগার করার সময় MultiPHP ব্যবহার করুন। |
| **P3 (Info)** | Jupiter থিমে **Inodes / File Usage** কাউন্টার দেখায় না | cPanel Sidebar | প্রয়োজনে Terminal-এ `quota` / `df -i` দিয়ে যাচাই করা যাবে। |

---

## ৭. অ্যাপ E2E চেক সারাংশ
- `/` (`PASS`, `0` overflow), `/bn` (`PASS`), `/books` (`PASS`, `12` বই), `/search?q=abyakta` (`PASS`, `1` ফলাফল), `/books/abyakta` (`PASS`), `/reader/abyakta` (`PASS`, `239` পৃষ্ঠা, `0` JS error), `/my-library` (`PASS`), `/wallet` (`PASS`, `"Account Balance"`, `0` `"wallet"` leak), `/account/profile` (`PASS`), `/support` (`PASS`), `/nonexistent-page-404-audit` (`PASS`, branded `404`).
- Mobile `375×812` spot-check (`/` ও `/my-library`): **PASS** (`scrollWidth: 375 / 375`).
