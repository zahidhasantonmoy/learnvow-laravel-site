# LearnVow — cPanel Complete Production Deployment Guide (শুরু থেকে লাইভ পর্যন্ত)

এই গাইডটি একদম শুরু (Beginner) থেকে **LearnVow (Laravel 13 + Filament + Livewire + Tailwind v4)** সাইটটিকে তোমার cPanel হোস্টিংয়ে (`vynixcore.top`) সম্পূর্ণ প্রোডাকশনে লাইভ করার জন্য তৈরি।

এখানে তোমার cPanel-এর আসল তথ্যই ব্যবহার করা হয়েছে:
- **Domain:** `vynixcore.top`
- **cPanel Username:** `caovbldc`
- **Home Directory:** `/home/caovbldc`
- **GitHub Repo:** `https://github.com/zahidhasantonmoy/learnvow-laravel-site` (branch: `main`)
- **Database Engine:** MariaDB 11.4.4 (`localhost:3306`)

---

## সাইট কীভাবে কাজ করবে? (নিরাপদ ফোল্ডার স্ট্রাকচার)

cPanel-এ কখনোই Laravel-এর পুরো কোড বা `.env` ফাইল সরাসরি `public_html`-এ রাখা উচিত নয় — তাতে পাসওয়ার্ড ও সিক্রেট ফাঁস হয়ে যাওয়ার ঝুঁকি থাকে। তাই আমরা নিরাপদ এই স্ট্রাকচারটি ব্যবহার করছি:

```text
/home/caovbldc/
├── learnvow_app/              ← Laravel-এর মূল কোড, .env, vendor/, storage/ (পাবলিকের বাইরে — নিরাপদ)
└── public_html/               ← শুধু ভিজিটরদের দেখার ফাইল (index.php, .htaccess, build/, css/, js/, robots.txt)
      └── storage -> ../learnvow_app/storage/app/public  (বইয়ের কভার ইমেজের লিংক)
```

ভালো খবর হলো: এই রিপোতে আমরা আগে থেকেই অটো-ডিপ্লয় ফাইলগুলো তৈরি করে রেখেছি:
- `.github/workflows/deploy-cpanel.yml` → **`git push origin main` করলেই অটোমেটিক বিল্ড ও লাইভ আপডেট হবে (সবচেয়ে ভালো উপায়)**
- `.cpanel.yml` + `deploy/cpanel-deploy.sh` → **cPanel-এর `Update from Remote` + `Deploy HEAD Commit` বাটন দিয়ে আপডেট করার জন্য**
- `deploy/cpanel-index.php` → `public_html` থেকে নিরাপদভাবে `learnvow_app` চালু করে

---

## ধাপ ১: PHP 8.4 চালু করা (খুবই জরুরি)

LearnVow-এর Laravel 13 ও Symfony প্যাকেজগুলোর জন্য **PHP 8.4 বা তার বেশি** লাগবে। তোমার cPanel-এ এখন `PHP 7.4` সেট করা আছে — এটা না বদলালে সাইট ৫০০ এরর দেবে।

1. cPanel-এ লগইন করে **Software** সেকশন থেকে **MultiPHP Manager**-এ যাও।
2. নিচের টেবিলে `vynixcore.top`-এর বাম পাশের চেকবক্সে টিক দাও।
3. ডান পাশে **PHP Version** ড্রপডাউন থেকে **PHP 8.4** (`ea-php84` অথবা `alt-php84`) সিলেক্ট করো।
4. **Apply** বাটনে ক্লিক করো।

### PHP এক্সটেনশন ও লিমিট চেক করা
1. cPanel → **Software** → **Select PHP Version**-এ যাও (যদি `alt-php84` ব্যবহার করো)।
2. নিচের এক্সটেনশনগুলোতে টিক দেওয়া আছে কি না দেখো (না থাকলে টিক দাও):
   - `pdo_mysql`, `mysqli`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `exif`, `fileinfo`, `xml`, `ctype`, `curl`, `openssl`, `tokenizer`
3. এরপর cPanel → **Software** → **MultiPHP INI Editor**-এ যাও → `vynixcore.top` সিলেক্ট করো → এই মানগুলো দাও ও **Apply** করো:
   - `memory_limit` = `512M`
   - `upload_max_filesize` = `64M`
   - `post_max_size` = `64M`
   - `max_execution_time` = `120`

---

## ধাপ ২: ফ্রি SSL (HTTPS) চালু করা

প্রোডাকশনে লগইন কুকি, পেমেন্ট ও Google SEO-র জন্য `https://` বাধ্যতামূলক।

1. cPanel → **Security** → **SSL/TLS Status**-এ যাও।
2. `vynixcore.top` এবং `www.vynixcore.top` সিলেক্ট করে **Run AutoSSL** বাটনে ক্লিক করো (১–২ মিনিট লাগতে পারে, সবুজ তালা দেখাবে)।
3. এরপর cPanel → **Domains** → **Domains**-এ যাও।
4. `vynixcore.top`-এর পাশে **Force HTTPS Redirect** সুইচটি **ON** করে দাও।

---

## ধাপ ৩: MariaDB ডাটাবেস ও ইউজার তৈরি করা

1. cPanel → **Databases** → **Manage My Databases**-এ যাও।
2. **Create New Database** ঘরে লেখো: `learnvow` → **Create Database** চাপো।
   - তোমার পুরো ডাটাবেস নাম হবে: `caovbldc_learnvow`
3. নিচে স্ক্রল করে **Database Users → Add New User**-এ যাও:
   - **Username:** `lvuser` (পুরো নাম হবে: `caovbldc_lvuser`)
   - **Password:** **Password Generator** দিয়ে একটি শক্তিশালী পাসওয়ার্ড বানাও (যেমন ১৮+ অক্ষরের; `#` বা `"` চিহ্ন এড়িয়ে চললে ভালো)। **পাসওয়ার্ডটি নোটপ্যাডে সেভ করে রাখো!**
   - **Create User** চাপো।
4. আরও নিচে স্ক্রল করে **Add User To Database** অংশে যাও:
   - **User:** `caovbldc_lvuser`
   - **Database:** `caovbldc_learnvow`
   - **Add** বাটনে ক্লিক করো।
5. পরের পেজে **ALL PRIVILEGES** বক্সে টিক দাও এবং নিচে **Make Changes** চাপো।

---

## ধাপ ৪: Auto-Deploy সেটআপ করা (২টি উপায়ের মধ্যে যেকোনো একটি বা দুটোই)

> **কোনটি ব্যবহার করবে?**
> - **উপায় A (GitHub Actions — সবচেয়ে সেরা ও সম্পূর্ণ অটো):** তুমি কোড করে শুধু `git push origin main` করবে, ২ মিনিটের মধ্যে GitHub নিজেই `composer install` ও `npm run build` (Tailwind CSS/JS) করে তোমার cPanel-এ আপলোড ও ডিপ্লয় করে দেবে! Shared Hosting-এর RAM কম থাকলেও কোনো সমস্যা হবে না।
> - **উপায় B (cPanel Pull & Deploy বাটন):** cPanel-এর **Git™ Version Control** থেকে ২ ক্লিকে ডিপ্লয় করা যায়। তবে শেয়ার্ড হোস্টিংয়ে Node.js বা RAM কম থাকলে CSS/JS বিল্ড (`npm run build`) আটকে যেতে পারে।
>
> **সাজেশন:** **উপায় A** সেটআপ করো — একবার সেটআপ করলে সারাজীবন শুধু `git push origin main` করলেই সাইট আপডেট হবে!

---

### উপায় A: GitHub Actions দিয়ে সম্পূর্ণ Auto-Deploy (Recommended)

#### A1. cPanel-এ SSH Key তৈরি করা (Terminal দিয়ে — সবচেয়ে সহজ, ১০ সেকেন্ড লাগবে)
*(cPanel-এর SSH Access UI পাসওয়ার্ড ছাড়া কী বানাতে দেয় না, তাই Terminal দিয়ে বানালে একদম ঝামেলামুক্ত হয়।)*

1. cPanel → **Advanced** → **Terminal**-এ যাও।
2. নিচের ৪ লাইন একসাথে কপি করে Terminal-এ পেস্ট করো ও `Enter` চাপো:
   ```bash
   mkdir -p ~/.ssh && chmod 700 ~/.ssh
   ssh-keygen -t ed25519 -N "" -C "github-actions-deploy" -f ~/.ssh/github_deploy
   cat ~/.ssh/github_deploy.pub >> ~/.ssh/authorized_keys && chmod 600 ~/.ssh/authorized_keys
   cat ~/.ssh/github_deploy
   ```
3. স্ক্রিনে `-----BEGIN OPENSSH PRIVATE KEY-----` থেকে `-----END OPENSSH PRIVATE KEY-----` পর্যন্ত যা দেখাবে, পুরোটা কপি করো (এটাই তোমার `CPANEL_SSH_KEY`)।

*(বিকল্প: চাইলে নিজের Windows PC-তে PowerShell-এ `ssh-keygen -t ed25519 -N "" -f github_deploy` চালিয়ে `.pub` ফাইলটা cPanel → SSH Access → Import Key দিয়ে Authorize করতে পারো।)*

#### A2. cPanel-এর SSH Port জেনে নেওয়া
সাধারণত cPanel-এ SSH পোর্ট `22` হয়, তবে অনেক হোস্টিং কোম্পানি `2222` বা অন্য পোর্ট ব্যবহার করে।
- cPanel-এর ডান পাশের **General Information → Server Information** অথবা হোস্টিং প্রোভাইডারের ওয়েলকাম ইমেইলে SSH Port দেখে নাও। না জানলে প্রথমে `22` দিয়ে চেষ্টা করো।

#### A3. GitHub-এ Secrets যোগ করা
1. ব্রাউজারে যাও: `https://github.com/zahidhasantonmoy/learnvow-laravel-site/settings/secrets/actions`
2. **New repository secret** বাটনে ক্লিক করে নিচের **৪টি Secret** একে একে যোগ করো:

| Secret Name | মান (Value) কী দেবে |
|---|---|
| `CPANEL_HOST` | `vynixcore.top` (অথবা তোমার cPanel-এর Shared IP Address, যদি ডোমেইন Cloudflare Proxy-র পেছনে থাকে তাহলে অবশ্যই **Shared IP** দিতে হবে!) |
| `CPANEL_USER` | `caovbldc` |
| `CPANEL_SSH_KEY` | ধাপ A1-এ কপি করা পুরো Private Key |
| `CPANEL_PORT` | `22` (অথবা তোমার হোস্টিংয়ের SSH পোর্ট) |

> **Cloudflare ব্যবহার করলে সাবধান!** তোমার `vynixcore.top` যদি Cloudflare-এ Orange Cloud (Proxied) করা থাকে, তবে `CPANEL_HOST`-এ ডোমেইন নাম দিলে SSH কানেক্ট হবে না। তখন cPanel-এর ডান পাশের **Shared IP Address** (যেমন `198.x.x.x`) বসাবে।

#### A4. প্রথম ডিপ্লয় চালানো
1. GitHub রিপোতে **Actions** ট্যাবে যাও।
2. বাম পাশে **Deploy LearnVow to cPanel** সিলেক্ট করো।
3. ডান পাশে **Run workflow** → সবুজ **Run workflow** বাটনে ক্লিক করো।
4. ১–২ মিনিট অপেক্ষা করো — সবুজ টিক (✅) এলে বুঝবে ফাইল, `vendor/` এবং Vite CSS/JS সব cPanel-এ পৌঁছে গেছে!

---

### উপায় B: cPanel Git™ Version Control (`Pull or Deploy` বাটন)

তুমি যদি GitHub Actions ছাড়া সরাসরি cPanel থেকেই ডিপ্লয় করতে চাও:
1. cPanel → **Files** → **Git™ Version Control**-এ যাও।
2. `learnvow-laravel-site`-এর পাশে **Manage** ক্লিক করো।
3. **Pull or Deploy** ট্যাবে যাও।
4. প্রথমে **Update from Remote** বাটনে ক্লিক করো (যাতে আমাদের নতুন `.cpanel.yml` ফাইলটি cPanel-এ চলে আসে)।
5. এবার দেখবে নীল রঙের **Deploy HEAD Commit** বাটনটি চালু হয়ে গেছে! সেটিতে ক্লিক করো।
6. কয়েক সেকেন্ড থেকে ১ মিনিট পর ডান পাশে **Last Deployment Information**-এ তারিখ ও সময় দেখাবে।

---

## ধাপ ৫: প্রোডাকশন `.env` ফাইল তৈরি করা (একবারই করতে হবে)

প্রথম ডিপ্লয় শেষ হওয়ার পর `/home/caovbldc/learnvow_app` ফোল্ডার তৈরি হয়ে যাবে। এখন আমাদের প্রোডাকশন কনফিগারেশন (`.env`) বসাতে হবে।

1. cPanel → **Advanced** → **Terminal**-এ ক্লিক করো (একটি কালো কমান্ড উইন্ডো খুলবে)।
2. নিচের কমান্ড দিয়ে তোমার সার্ভারের PHP 8.4-এর সঠিক পথ চেক করো:

```bash
for p in /opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/ea-php84 /opt/alt/php84/usr/bin/php $(which php); do [ -x "$p" ] && echo "$p => $($p -r 'echo PHP_VERSION;')"; done
```

যে লাইনটিতে `8.4.x` দেখাবে (যেমন `/opt/cpanel/ea-php84/root/usr/bin/php`), সেটাই আমরা নিচের কমান্ডগুলোতে ব্যবহার করব! সুবিধার জন্য নিচের কমান্ডে `PHP84` সেট করে নাও:

```bash
PHP84=/opt/cpanel/ea-php84/root/usr/bin/php
```
*(তোমার টার্মিনালে যদি `/opt/alt/php84/usr/bin/php` দেখায়, তবে উপরের লাইনে সেটাই বসাবে।)*

3. এবার একটি নতুন `APP_KEY` জেনারেট করো ও স্ক্রিন থেকে কপি করে রাখো:

```bash
cd /home/caovbldc/learnvow_app
cp .env.example .env
$PHP84 artisan key:generate --show
```

স্ক্রিনে `base64:xxxxxxxx...=` এরকম একটি কোড দেখাবে। সেটি কপি করো।

4. এবার cPanel → **Files** → **File Manager**-এ যাও:
   - উপরের ডান কোণায় **Settings** চাপো → **Show Hidden Files (dotfiles)**-এ টিক দিয়ে **Save** করো।
   - বাম পাশে `/home/caovbldc/learnvow_app` ফোল্ডারে ঢোকো।
   - `.env` ফাইলে রাইট-ক্লিক → **Edit** করো।
   - ভেতরের সব মুছে নিচের প্রোডাকশন কনফিগারেশনটি পেস্ট করো (এবং `CHANGE_ME` জায়গাগুলো তোমার আসল তথ্য দিয়ে বদলে দাও):

```env
APP_NAME=LearnVow
APP_ENV=production
APP_KEY=base64:এখানে_উপরে_পাওয়া_APP_KEY_বসাও
APP_DEBUG=false
APP_URL=https://vynixcore.top

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

# MariaDB Database (ধাপ ৩-এ তৈরি করা তথ্য)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=caovbldc_learnvow
DB_USERNAME=caovbldc_lvuser
DB_PASSWORD="ধাপ_৩_এর_ডাটাবেস_পাসওয়ার্ড"

# Shared cPanel-এ Redis না থাকায় database driver ব্যবহার করা নিরাপদ ও স্থিতিশীল
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
CACHE_PREFIX=learnvow_cache_

SCOUT_DRIVER=database

# Email (ধাপ ৮-এ cPanel Email খোলার পর SMTP তথ্য বসাবে; শুরুতে log রাখতে পারো)
MAIL_MAILER=log
MAIL_HOST=mail.vynixcore.top
MAIL_PORT=465
MAIL_USERNAME=noreply@vynixcore.top
MAIL_PASSWORD=""
MAIL_SCHEME=smtps
MAIL_FROM_ADDRESS="noreply@vynixcore.top"
MAIL_FROM_NAME="LearnVow"

# Cloudflare R2 (বইয়ের EPUB, Audio ও Backup-এর জন্য — ধাপ ৮ দেখো; খালি রাখলে local fallback কাজ করবে)
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_REGION=auto
R2_BUCKET=
R2_ENDPOINT=
R2_URL=
R2_USE_PATH_STYLE_ENDPOINT=false

# Super Admin অ্যাকাউন্ট (অবশ্যই শক্তিশালী ইমেইল ও পাসওয়ার্ড দাও!)
SUPER_ADMIN_NAME="LearnVow Owner"
SUPER_ADMIN_EMAIL=owner@vynixcore.top
SUPER_ADMIN_PHONE=+8801700000000
SUPER_ADMIN_PASSWORD="একটি_খুবই_শক্তিশালী_পাসওয়ার্ড_দাও"

# Optional Google Login
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

VITE_APP_NAME="${APP_NAME}"
```

5. **Save Changes** বাটনে ক্লিক করো।

---

## ধাপ ৬: ডাটাবেস Migrate ও Seed করা (প্রথমবার লাইভ করার শেষ ধাপ!)

আবার cPanel **Terminal**-এ যাও এবং নিচের কমান্ডগুলো চালাও:

```bash
PHP84=/opt/cpanel/ea-php84/root/usr/bin/php
cd /home/caovbldc/learnvow_app

# ১. সব ডাটাবেস টেবিল তৈরি করা
$PHP84 artisan migrate --force
```

এবার **দুইটির মধ্যে যেকোনো একটি** সিড (Seed) কমান্ড চালাও:

- **অপশন ১ — আসল প্রোডাকশন (কোনো ডেমো বই বা ফেক ইউজার থাকবে না — শুধু ৭টি Role, তোমার Super Admin এবং বাংলা ডিকশনারি থাকবে):**
  ```bash
  $PHP84 artisan db:seed --class=RolesAndSuperAdminSeeder --force
  $PHP84 artisan db:seed --class=DictionarySeeder --force
  ```

- **অপশন ২ — টেস্ট/ডেমো সাইট (নমুনা বই, লেখক ও রিভিউসহ দেখতে চাইলে):**
  ```bash
  $PHP84 artisan db:seed --force
  ```

এরপর প্রোডাকশন স্পিড ক্যাশ ও স্টোরেজ লিংক নিশ্চিত করো:

```bash
ln -sfn /home/caovbldc/learnvow_app/storage/app/public /home/caovbldc/public_html/storage
$PHP84 artisan optimize:clear
$PHP84 artisan config:cache
$PHP84 artisan route:cache
$PHP84 artisan view:cache
```

**অভিনন্দন!** এখন ব্রাউজারে **`https://vynixcore.top`** ভিজিট করো — তোমার সাইট লাইভ হয়ে গেছে!

---

## ধাপ ৭: Cron Jobs সেটআপ করা (অটো-সাবস্ক্রিপশন, ব্যাকআপ ও ব্যাকগ্রাউন্ড ইমেইল/ওয়াটারমার্ক)

LearnVow-এ প্রতিদিন সাবস্ক্রিপশন নবায়ন, ম্যানুয়াল পেমেন্ট চেক, ব্যাকআপ এবং কিউ জব (ইমেইল, বইয়ের ওয়াটারমার্ক, কোট কার্ড) চলে। Shared cPanel-এ এগুলো চালাতে **২টি Cron Job** যোগ করতে হবে।

1. cPanel → **Advanced** → **Cron Jobs**-এ যাও।
2. নিচে **Add New Cron Job**-এ **Common Settings** থেকে **Once Per Minute (`* * * * *`)** সিলেক্ট করো।

### Cron Job ১ (Laravel Scheduler — সাবস্ক্রিপশন ও ব্যাকআপ)
**Command** ঘরে পেস্ট করো (তোমার সার্ভারের PHP 8.4 পথ মিলিয়ে নাও):
```bash
/opt/cpanel/ea-php84/root/usr/bin/php /home/caovbldc/learnvow_app/artisan schedule:run >> /dev/null 2>&1
```
এরপর **Add New Cron Job** চাপো।

### Cron Job ২ (Queue Worker — ইমেইল, ওয়াটারমার্ক ও কভার প্রসেসিং)
আবার **Once Per Minute (`* * * * *`)** সিলেক্ট করে **Command** ঘরে পেস্ট করো:
```bash
/usr/bin/flock -n /home/caovbldc/learnvow_queue.lock /opt/cpanel/ea-php84/root/usr/bin/php /home/caovbldc/learnvow_app/artisan queue:work database --stop-when-empty --max-time=50 --tries=3 >> /dev/null 2>&1
```
*(এখানে `flock -n` ব্যবহার করা হয়েছে যাতে একই সময়ে দুইটা queue worker চালু হয়ে RAM না খেয়ে ফেলে।)*
এরপর **Add New Cron Job** চাপো।

---

## ধাপ ৮: আসল প্রোডাকশন সার্ভিসগুলো চালু করা (Email ও Cloudflare R2)

### ক) cPanel থেকে প্রফেশনাল ইমেইল (`noreply@vynixcore.top`) চালু করা
1. cPanel → **Email** → **Email Accounts** → **+ Create** ক্লিক করো।
2. Username: `noreply` (ইমেইল হবে `noreply@vynixcore.top`), শক্তিশালী পাসওয়ার্ড দাও → **Create**।
3. এবার `/home/caovbldc/learnvow_app/.env` এডিট করে বদলে দাও:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=mail.vynixcore.top
   MAIL_PORT=465
   MAIL_USERNAME=noreply@vynixcore.top
   MAIL_PASSWORD="ইমেইলের_পাসওয়ার্ড"
   MAIL_SCHEME=smtps
   MAIL_FROM_ADDRESS="noreply@vynixcore.top"
   ```
4. Terminal-এ চালাও:
   ```bash
   /opt/cpanel/ea-php84/root/usr/bin/php /home/caovbldc/learnvow_app/artisan config:cache
   ```

### খ) Cloudflare R2 (পেইড EPUB/অডিও বই ও ব্যাকআপ স্টোরেজ — ১০ GB ফ্রি)
শেয়ার্ড হোস্টিংয়ে বড় অডিওবুক বা EPUB না রেখে **Cloudflare R2** ব্যবহার করা সবচেয়ে নিরাপদ (কারণ বইয়ের সরাসরি URL কখনো ফাঁস হয় না, ১৫ মিনিটের Signed URL দিয়ে স্ট্রিম হয়)।
1. [dash.cloudflare.com](https://dash.cloudflare.com) → **R2 Object Storage** → **Create bucket** (`learnvow-private`)।
2. **Manage R2 API Tokens** → **Create API Token** → Permission: **Object Read & Write** (শুধু `learnvow-private` বাকেটের জন্য)।
3. প্রাপ্ত `Access Key ID`, `Secret Access Key` এবং `Endpoint` (`https://<ACCOUNT_ID>.r2.cloudflarestorage.com`) এনে `.env`-এর `R2_*` লাইনগুলোতে বসাও।
4. Terminal-এ `artisan config:cache` চালাও।

---

## ধাপ ৯: লাইভ সাইট চেকলিস্ট (সব ঠিক আছে কি না যাচাই)

ব্রাউজারে এই লিংকগুলো খুলে চেক করো:
- [ ] `https://vynixcore.top` — হোমপেজ সুন্দর ডিজাইন ও সবুজ-ক্রিম কালারসহ লোড হচ্ছে (কোনো সাদা-কালো ভাঙা পেজ নয়)
- [ ] `https://vynixcore.top/bn` — বাংলা ভার্সন ঠিকভাবে দেখাচ্ছে
- [ ] `https://vynixcore.top/up` — সবুজ হেলথ পেজ দেখাচ্ছে
- [ ] `https://vynixcore.top/admin` — Filament লগইন পেজ সুন্দর স্টাইলসহ আসছে এবং তোমার `SUPER_ADMIN_EMAIL` + `SUPER_ADMIN_PASSWORD` দিয়ে লগইন হচ্ছে
- [ ] `https://vynixcore.top/robots.txt` — লোড হচ্ছে এবং `OAI-SearchBot`, `PerplexityBot`, `ClaudeBot` অনুমোদিত আছে
- [ ] `https://vynixcore.top/sitemap.xml` — XML সাইটম্যাপ দেখাচ্ছে
- [ ] **নিরাপত্তা টেস্ট:** `https://vynixcore.top/.env` খুললে **404 Not Found বা 403 Forbidden** আসতে হবে (কখনই ফাইলটি ডাউনলোড বা দেখা যাবে না!)

---

## ধাপ ১০: এরপর প্রতিদিন কীভাবে সাইট আপডেট করবে?

একবার উপরের সব ধাপ শেষ হলে পরবর্তীতে কাজ করা একদম পানির মতো সহজ:

### যদি উপায় A (GitHub Actions) চালু করে থাকো:
1. নিজের PC-তে কোড এডিট করো ও টেস্ট করো (`php artisan test`)।
2. কমিট ও পুশ করো:
   ```bash
   git add .
   git commit -m "feat: নতুন ফিচারের বিবরণ"
   git push origin main
   ```
3. **ব্যস!** আর কিছু করতে হবে না। ১–২ মিনিটের মধ্যে GitHub Actions নিজেই বিল্ড করে `https://vynixcore.top`-এ লাইভ আপডেট করে দেবে।

### যদি উপায় B (cPanel Pull & Deploy) ব্যবহার করো:
1. নিজের PC থেকে `git push origin main` করো।
2. cPanel → **Git™ Version Control** → **Manage** → **Pull or Deploy** → প্রথমে **Update from Remote**, তারপর **Deploy HEAD Commit** চাপো।

---

## ধাপ ১১: সাধারণ সমস্যা ও দ্রুত সমাধান (Troubleshooting)

| সমস্যা | কারণ | সমাধান |
|---|---|---|
| **500 Internal Server Error** | `.env` ভুল, `APP_KEY` খালি, বা ডাটাবেস পাসওয়ার্ড ভুল | File Manager বা Terminal দিয়ে `/home/caovbldc/learnvow_app/storage/logs/laravel.log`-এর শেষ ৩০ লাইন দেখো। |
| **ডিজাইন/রঙ নেই (সাদা-কালো HTML)** | `public_html/build/` নেই অথবা `APP_URL` `http://` আছে | `.env`-এ `APP_URL=https://vynixcore.top` দাও, GitHub Actions পুনরায় রান করো, তারপর `artisan config:cache` চালাও। |
| **`Your php version (7.4.x) does not satisfy`** | CLI `php` এখনো পুরোনো ভার্সন দেখাচ্ছে | `php`-এর বদলে পুরো পথ ব্যবহার করো: `/opt/cpanel/ea-php84/root/usr/bin/php` |
| **GitHub Actions SSH Connection Timed Out** | `CPANEL_HOST` Cloudflare Proxy-র পেছনে অথবা SSH পোর্ট `22` নয় | `CPANEL_HOST`-এ ডোমেইনের বদলে cPanel-এর **Shared IP** বসাও, এবং হোস্টিংয়ের আসল SSH পোর্ট `CPANEL_PORT`-এ দাও। |
| **Filament `/admin` স্টাইল ভাঙা বা Loading... আটকে আছে** | Filament অ্যাসেট পাবলিশ হয়নি | Terminal-এ চালাও: `$PHP84 artisan filament:assets` তারপর `cp -r /home/caovbldc/learnvow_app/public/{css,js,fonts} /home/caovbldc/public_html/` |
| **বইয়ের কভার ইমেজ ভাঙা দেখাচ্ছে** | `public_html/storage` লিংক তৈরি হয়নি | Terminal-এ চালাও: `ln -sfn /home/caovbldc/learnvow_app/storage/app/public /home/caovbldc/public_html/storage` |

---

## নোট: ভবিষ্যতে ট্রাফিক বাড়লে
cPanel শেয়ার্ড হোস্টিং দিয়ে তুমি নিশ্চিন্তে লঞ্চ ও প্রথম কয়েক হাজার ইউজার সামলাতে পারবে। পরবর্তীতে যখন অনেক ট্রাফিক হবে এবং **Redis + Laravel Horizon** (Dedicated Queue Worker) দরকার হবে, তখন একই কোড কোনো পরিবর্তন ছাড়াই একটি VPS (যেমন DigitalOcean/Hetzner/Vultr)-এ সরিয়ে নেওয়া যাবে — শুধু `.env`-এ `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis` করে দিলেই চলবে।
