# LearnVow Flutter (Android) অ্যাপ — পূর্ণাঙ্গ মাস্টার প্ল্যান ও AI ইনস্ট্রাকশন প্লেবুক

> **প্রজেক্ট:** LearnVow (`শেখার অঙ্গীকার`) — বাংলাদেশ-ফার্স্ট ইবুক ও অডিওবুক প্ল্যাটফর্ম  
> **ফোল্ডার লোকেশন:** `android-app/learnvow-flutter/` (মূল অ্যাপ; `android-app/sms-payment-gateway-android/` থেকে সম্পূর্ণ আলাদা)  
> **ব্যাকএন্ড:** Laravel 13 + Sanctum Bearer Token API (`/api/v1/*`) — `laravel/routes/api.php`  
> **ডিজাইন সিস্টেম (লকড):** **Direction 2 — Quiet Daylight** (`stitch-docs/design/web/DESIGN.md` ও `AGENTS.md`)  
> **ভার্সন:** 1.1 (কোডবেস ও `SCREENS.md` অডিট করে পরিমার্জিত — অফলাইন রিডার, Play Store ফ্লেভার, ডিপ লিংক, FCM, মেইনটেন্যান্স/ফোর্স-আপডেট ও রিলিজ সাইনিং যুক্ত)

---

> **গুরুত্বপূর্ণ ডিজাইন সতর্কতা:** রিপোজিটরির পুরনো `stitch-docs/design/DESIGN.md` ফাইলে বেগুনি/কোরাল ("Dhaka Electric") রঙ রয়ে গেছে। কিন্তু `AGENTS.md` ও `stitch-docs/design/web/DESIGN.md` অনুযায়ী লকড ডিজাইন হলো **Quiet Daylight** (`#F6F8FA` ক্যানভাস, `#FFFFFF` সারফেস, `#0F5C73` প্রাইমারি ওশান-টিল, `#5B6AD0` প্রিমিয়াম অ্যাকসেন্ট, ডার্ক `#0B1117` / `#56C2DE`, সেপিয়া `#F2EAD7`)। AI-কে সর্বদা **Quiet Daylight** অনুসরণ করতে বলবেন।

---

## ১. রোল (Role) ও স্কোপ স্ট্র্যাটেজি

৭টি রোলের সবগুলো অ্যান্ড্রয়েড অ্যাপে বানালে অ্যাপ ভারী হবে, AI বিভ্রান্ত হবে এবং অ্যাডমিন সিকিউরিটি ঝুঁকি বাড়বে।

| রোল | অ্যান্ড্রয়েড অ্যাপে থাকবে? | কী কী ফিচার থাকবে |
|---|---|---|
| **`guest`** | **হ্যাঁ (ফেজ ১–৩)** | অনবোর্ডিং ভাষা নির্বাচন (`EN/BN`), হোম, ব্রাউজ/ক্যাটালগ, সার্চ, ক্যাটাগরি, বইয়ের বিস্তারিত, লেখকের প্রোফাইল, ফ্রি বই ও স্যাম্পল চ্যাপ্টার পড়া, হেল্প/FAQ, লগইন/রেজিস্টার |
| **`reader`** | **হ্যাঁ (ফেজ ২–৭)** | লাইব্রেরি, WebView + অফলাইন EPUB/PDF রিডার, অডিওবুক প্লেয়ার, অফলাইন ওয়াটারমার্কড ডাউনলোড, প্রগ্রেস/হাইলাইট/নোট/বুকমার্ক সিঙ্ক (অফলাইন কিউসহ), ডিকশনারি ও ভোকাবুলারি, উইশলিস্ট ও কালেকশন, রিডিং স্ট্যাটস, অর্ডার/TrxID/অ্যাকাউন্ট ব্যালেন্স/সাবস্ক্রিপশন/গিফট/প্রিন্ট অর্ডার, ৩-ডিভাইস ম্যানেজমেন্ট, সাপোর্ট টিকিট, রিপোর্ট/অভিযোগ, অ্যাকাউন্ট ডিলিট |
| **`author`** | **লাইট ভার্সন (ফেজ ৮ — ঐচ্ছিক)** | শুধু `/api/v1/author/*` দিয়ে ড্যাশবোর্ড, বইয়ের স্ট্যাটাস, আয়, রিডিং শেয়ার, পে-আউট রিকোয়েস্ট ও অ্যাপ্লিকেশন স্ট্যাটাস দেখা। ভারী EPUB/কভার আপলোড ও এডিট ওয়েব Author Studio-তেই থাকবে |
| **`admin` / `super-admin`** | **না (শুধু ওয়েব/Filament)** | পেমেন্ট ভেরিফিকেশন, পে-আউট অনুমোদন, সেটিংস, রোল ম্যানেজমেন্ট — ওয়েবেই নিরাপদ (কোনো API নেই) |
| **`support` / `print-partner`** | **না (শুধু ওয়েব)** | ইন্টারনাল মডারেশন ও প্রিন্ট অর্ডার ওয়ার্কফ্লো — ব্রাউজারেই ভালো কাজ করে |

### লকড বিজনেস নিয়ম (অ্যাপে কখনো ভাঙবেন না)

1. **Role ≠ Plan ≠ Status:** `GET /api/v1/me` থেকে পাওয়া `roles`, `plan` (`free`/`premium`), `status` (`active`/`trial`/`grace`/`suspended`/`banned`) সবসময় আলাদাভাবে দেখাবেন।
2. **টাকা (Integer Poisha):** ব্যাকএন্ড সব টাকা integer পয়সায় (`৳১ = ১০০ পয়সা`) দেয়। Flutter অ্যাপে কখনো ডিসকাউন্ট/টোটাল/শেয়ার নিজে হিসাব বা `double` দিয়ে টাকা ম্যানেজ করবেন না — শুধু ফরম্যাট করে দেখাবেন।
3. **লেবেল ও ভাষা:** ব্যালেন্সের নাম সর্বদা **"অ্যাকাউন্ট ব্যালেন্স"** / **"Account Balance"** (কখনো `"wallet"` নয়)। বাংলায় সর্বত্র আনুষ্ঠানিক **"আপনি"** ব্যবহার করবেন। অনুপাতের উভয় পাশে বাংলা সংখ্যা (`★ ৪.৭/৫`, `২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায়`)।
4. **বিজ্ঞাপন (AdMob):** শুধু ফ্রি/গেস্ট হোম ও ব্রাউজ পেজে। প্রিমিয়াম ইউজারদের জন্য সম্পূর্ণ বিজ্ঞাপনমুক্ত, এবং **রিডার বা অডিওবুক প্লেয়ারের ভেতরে শূন্য (০) বিজ্ঞাপন**।
5. **২টি বিল্ড ফ্লেভার (`play` বনাম `direct`):**
   - `play` ফ্লেভার (`--dart-define=ENABLE_IN_APP_PAYMENT=false`): Google Play Store-এর "Reader App" পলিসি অনুযায়ী অ্যাপে বাইরের bKash/Nagad পেমেন্ট CTA লুকানো থাকবে (ইউজার ওয়েবে কিনে অ্যাপে পড়বেন)।
   - `direct` ফ্লেভার (`--dart-define=ENABLE_IN_APP_PAYMENT=true`): ওয়েবসাইট থেকে সরাসরি ডাউনলোড করা APK, যেখানে অ্যাপের ভেতরেই পূর্ণ bKash/Nagad TrxID চেকআউট, টপ-আপ ও সাবস্ক্রিপশন থাকবে।
6. **X-Device-Id ও ৩-ডিভাইস এনফোর্সমেন্ট:** প্রতিটি অথেনটিকেটেড রিকোয়েস্টে `Dio` ইন্টারসেপ্টর দিয়ে বাধ্যতামূলক `X-Device-Id` হেডার পাঠাতে হবে।

---

## ২. কাজ শুরুর পূর্বপ্রস্তুতি (Prerequisites Checklist)

1. **Flutter SDK:** এই মেশিনে ইতিমধ্যে ইনস্টল আছে (`C:\dev\flutter\bin\flutter.bat`)। শুরু করার আগে `flutter doctor` চালিয়ে Android SDK, Android licenses এবং একটি Emulator (API 34/35) বা USB-কানেক্টেড অ্যান্ড্রয়েড ফোন ঠিক আছে কি না নিশ্চিত করুন।
2. **ব্যাকএন্ড সার্ভার URL:**
   - লোকাল Emulator: `http://10.0.2.2:8000/api/v1`
   - USB ফিজিক্যাল ফোন: `adb reverse tcp:8000 tcp:8000` চালিয়ে `http://127.0.0.1:8000/api/v1`
   - স্টেজিং/টেস্ট: `https://vynixcore.top/api/v1` (কখনো প্রোডাকশন ডাটাবেসে র‍্যান্ডম টেস্ট ডাটা বানাবেন না)
3. **বান্ডেলড ফন্ট (Self-hosted `.ttf`):** বর্তমানে `laravel/public` বা `laravel/resources`-এ Flutter-এর জন্য `.ttf` ফন্ট নেই। তাই ফেজ ১-এ `NotoSansBengali` (Regular/Medium/SemiBold/Bold), `NotoSerifBengali` (Regular/Bold), `Inter` (Regular/Medium/SemiBold/Bold), এবং `JetBrainsMono` (Regular) `.ttf` ফাইলগুলো `android-app/learnvow-flutter/assets/fonts/`-এ বান্ডেল করবেন — রানটাইমে Google Fonts ডাউনলোড করবেন না।
4. **Git ও সিকিউরিটি হাইজিন:**
   - মূল `.gitignore` ও `android-app/learnvow-flutter/.gitignore`-এ `build/`, `.dart_tool/`, `local.properties`, `*.apk`, `*.aab`, `*.jks`, `key.properties`, `google-services.json` অবশ্যই ইগনোরড থাকতে হবে।
   - কাজ আলাদা ব্রাঞ্চে (`feat/flutter-app`) বা প্রতি ফেজ ভেরিফাই করে Conventional Commit (`feat(flutter): ...`) দিয়ে করবেন।

---

## ৩. টেক স্ট্যাক ও ফোল্ডার আর্কিটেকচার

### ৩.১ প্যাকেজ ব্লুপ্রিন্ট (`pubspec.yaml`)

| কাজ | প্যাকেজ | কেন এই প্যাকেজ |
|---|---|---|
| স্টেট ম্যানেজমেন্ট | `flutter_riverpod` | কম্পাইল-টাইম সেফ, AI পরিষ্কার ও প্রেডিক্টেবল কোড লেখে |
| রাউটিং ও ডিপ লিংক | `go_router` | Role/Auth redirect guard এবং App Links হ্যান্ডলিং সহজ |
| নেটওয়ার্কিং | `dio` | Interceptor দিয়ে Bearer token, `X-Device-Id`, `Accept-Language`, `401`/`503` হ্যান্ডলিং |
| সিকিউর স্টোরেজ | `flutter_secure_storage` | Sanctum Bearer টোকেন ও স্থায়ী `device_id` এনক্রিপ্টেড রাখা |
| ডিভাইস তথ্য | `device_info_plus` + `uuid` | ৩-ডিভাইস লিমিটের জন্য মডেল নাম ও UUID |
| WebView রিডার | `webview_flutter` | অনলাইন Laravel রিডার + লোকাল `127.0.0.1` অফলাইন EPUB রিডার |
| অডিওবুক প্লেয়ার | `just_audio` + `audio_service` | ব্যাকগ্রাউন্ড প্লেব্যাক, লক-স্ক্রিন কন্ট্রোল, স্পিড ও স্লিপ টাইমার |
| অফলাইন স্টোরেজ ও সিঙ্ক কিউ | `path_provider` + `sqflite` | অ্যাপ-প্রাইভেট ফোল্ডারে ওয়াটারমার্কড EPUB/অডিও এবং অফলাইন প্রগ্রেস/বুকমার্ক সিঙ্ক কিউ |
| ইমেজ ক্যাশ | `cached_network_image` | ২:৩ বইয়ের কভার দ্রুত লোড (স্লো ৩জি/৪জি নেটওয়ার্কেও স্মুথ) |
| লোকালাইজেশন | `flutter_localizations` + `intl` | `app_en.arb` ও `app_bn.arb` |
| নেটওয়ার্ক ও শেয়ারিং | `connectivity_plus`, `share_plus`, `url_launcher`, `package_info_plus` | অফলাইন ডিটেকশন, কোট-কার্ড/রেফারেল শেয়ার, ওয়েব লিংক, ভার্সন চেক |
| আইকন ও স্প্ল্যাশ | `flutter_launcher_icons`, `flutter_native_splash` | Quiet Daylight লোগো ও অ্যাডাপ্টিভ আইকন |
| স্ক্রিন প্রোটেকশন | `screen_protector` (বা Android MethodChannel `FLAG_SECURE`) | পেইড বই পড়ার সময় স্ক্রিনশট/স্ক্রিন-রেকর্ডিং ব্লক (ফ্রি বইয়ে চালু নয়) |
| পুশ নোটিফিকেশন (ফেজ ৭) | `firebase_messaging` + `flutter_local_notifications` | পেমেন্ট ভেরিফায়েড, ৩/১ দিন রিনিউয়াল রিমাইন্ডার, নতুন বই রিলিজ |

### ৩.২ ফোল্ডার স্ট্রাকচার (`android-app/learnvow-flutter/lib/`)

```text
android-app/learnvow-flutter/
├── assets/
│   ├── fonts/               # NotoSansBengali, NotoSerifBengali, Inter, JetBrainsMono (.ttf)
│   ├── images/              # Quiet Daylight emblem, empty states
│   └── reader/              # অফলাইন EPUB রিডার শেল (index.html, epub.min.js, jszip.min.js)
├── lib/
│   ├── main.dart
│   ├── app.dart
│   ├── core/
│   │   ├── config/          # app_config.dart (API_BASE_URL, ENABLE_IN_APP_PAYMENT, flavor)
│   │   ├── theme/           # app_colors.dart (Quiet Daylight), app_theme.dart
│   │   ├── network/         # dio_client.dart, auth_interceptor.dart, api_exception.dart
│   │   ├── storage/         # secure_storage.dart, device_id_service.dart, sync_queue_db.dart
│   │   ├── l10n/            # app_en.arb, app_bn.arb, bn_numeral.dart, money_formatter.dart
│   │   ├── router/          # app_router.dart (Guest/Reader/Author + deep link routes)
│   │   └── widgets/         # book_card.dart, maintenance_view.dart, force_update_dialog.dart, empty/error
│   └── features/
│       ├── onboarding/      # প্রথম লঞ্চ ভাষা নির্বাচন (EN/BN — কখনো IP দেখে বদলাবে না)
│       ├── auth/            # OTP, Email Login, Register, Forgot Password, Email/Phone Verify
│       ├── catalog/         # Home, Browse, Search, Categories, Book Detail, Series, Author Profile
│       ├── library/         # My Library, Offline Library, Wishlist, Collections
│       ├── reader/          # Online WebView Reader, Localhost Offline EPUB Reader, Notebook, Dictionary
│       ├── audiobook/       # Full Player, Mini Player, Audio Service Handler
│       ├── billing/         # Checkout, Manual TrxID, Fix TrxID, Account Balance, Subscription, Orders, Gifts, Print
│       ├── engagement/      # Reading Stats, Vocabulary Quiz, Notifications, Book Clubs, Quote Card
│       ├── account/         # Profile, Devices (3-limit), Support Tickets (list/thread/reply), Reports, Delete Account
│       └── author_lite/     # (Phase 8 Optional) Application Status, Dashboard, Books, Earnings, Payouts
└── test/                    # Unit & Widget tests
```

---

## ৪. ফেজ-বাই-ফেজ মাস্টার বিল্ড রোডম্যাপ (ফেজ ০ → ফেজ ৯)

### ফেজ ০: ব্যাকএন্ড API প্রস্তুতি (Flutter কোড শুরুর আগে Laravel-এ জরুরি ফিক্স)

`laravel/routes/api.php` ও `stitch-docs/design/SCREENS.md` অডিট করে পাওয়া **বাস্তব গ্যাপগুলো** (এগুলো আগেই না করলে অ্যাপ মাঝপথে আটকে যাবে):

1. **WebView Reader সেশন হ্যান্ডঅফ (`POST /api/v1/reader-session`):**
   - `/reader/{slug}` ওয়েব সেশন কুকি (`$request->user()`) দিয়ে ইউজার চেনে, কিন্তু Flutter-এ থাকে Sanctum Bearer টোকেন।
   - ৬০-সেকেন্ড মেয়াদের ওয়ান-টাইম Signed URL হ্যান্ডঅফ বানাতে হবে যাতে Flutter WebView নিরাপদে ইউজারের সেশন তৈরি করে `/reader/{slug}?embed=1` লোড করে।
2. **অ্যাপ কনফিগ ও মেইনটেন্যান্স চেক (`GET /api/v1/health` আপডেট বা `/api/v1/app-config`):**
   - রেসপন্সে `min_android_version`, `latest_android_version`, `maintenance_mode`, `maintenance_message_en`, `maintenance_message_bn`, এবং অ্যাক্টিভ `feature_flags` পাঠানো — যাতে মেইনটেন্যান্স বা জরুরি আপডেটে অ্যাপ ক্র্যাশ না করে।
3. **Google Play বাধ্যতামূলক ও মিসিং অ্যাকাউন্ট API:**
   - `DELETE /api/v1/me` (অ্যাকাউন্ট ডিলিট — Super Admin ব্লক, টোকেন ও অ্যাক্টিভ সেশন রিভোক)।
   - `PUT /api/v1/me/password`, `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password`।
   - `POST /api/v1/me/devices/fcm-token` (পুশ নোটিফিকেশনের জন্য ডিভাইসের FCM টোকেন সেভ) + `X-Device-Id` হেডার কঠোরভাবে এনফোর্স করা।
4. **লাইব্রেরি, অর্ডার, অডিওবুক ও পেমেন্ট ফিক্স:**
   - `GET /api/v1/me/library`-তে cover URL, `book_type`, `has_audiobook`, `progress_percent` এবং pagination নিশ্চিত করা।
   - `GET /api/v1/orders/{order}` (সিঙ্গেল অর্ডার ডিটেইল) যোগ করা।
   - `AudiobookController::streamChapter()`-এ HTTP `Range` (`206 Partial Content`) সাপোর্ট — এটি ছাড়া `just_audio` সিক (seek) কাজ করে না।
   - `BillingController`-এ হার্ডকোডেড মার্চেন্ট নম্বর সরিয়ে `AdminOperationsService::manualAccounts()` ও ডাইনামিক প্রাইস/ট্রায়াল ব্যবহার করা।
5. **সাপোর্ট টিকিট, রিপোর্ট ও ছোট মিসিং CRUD API:**
   - `GET /api/v1/support/tickets`, `GET /api/v1/support/tickets/{ticket}`, `POST /api/v1/support/tickets/{ticket}/reply` (এখন শুধু `POST /support/tickets` আছে)।
   - `POST /api/v1/reports` (বইয়ের ভুল/টাইপো বা ৪৮-ঘণ্টা কপিরাইট রিপোর্ট)।
   - `PATCH/DELETE /api/v1/collections/{collection}`, `DELETE /api/v1/vocabulary/{entry}`, `GET /api/v1/author/application` (অথর অ্যাপ্লিকেশন স্ট্যাটাস)।

> **ভেরিফিকেশন গেট (ফেজ ০):** নতুন/আপডেট করা প্রতিটি API এন্ডপয়েন্টের জন্য Laravel Pest feature test লিখতে হবে এবং `php artisan test` ১০০% পাস হতে হবে।

---

### ফেজ ১: Flutter ফাউন্ডেশন, থিম, ফন্ট, ভাষা ও API ক্লায়েন্ট

- `android-app/learnvow-flutter`-এ প্রজেক্ট ইনিশিয়ালাইজ (`com.learnvow.app`) + `.gitignore` সুরক্ষা (`local.properties`, `*.jks`, `key.properties`, `build/`, `*.apk`, `*.aab`)।
- Quiet Daylight লাইট ও ডার্ক থিম (`#F6F8FA`, `#FFFFFF`, `#0F5C73`, `#5B6AD0`, `#0B1117`, `#56C2DE`) + বান্ডেলড `.ttf` ফন্ট।
- `EN` ও `BN` লোকালাইজেশন (`app_en.arb`, `app_bn.arb`) + `BnNumeral` + `MoneyFormatter` (integer poisha → `৳99` / `৳৯৯`)।
- `AppConfig` (`API_BASE_URL`, `ENABLE_IN_APP_PAYMENT`, ফ্লেভার) + `DioClient` (`Accept: application/json`, `Accept-Language`, `X-Device-Id`, `Authorization: Bearer ...`)।
- `AppSplash` ও `Onboarding` (ভাষা নির্বাচন) + মেইনটেন্যান্স/ফোর্স-আপডেট চেক (`GET /api/v1/health`) + গ্লোবাল ক্র্যাশ/এরর হ্যান্ডলার।
- **ভেরিফিকেশন গেট:** `flutter analyze` (০ এরর/ওয়ার্নিং), `flutter test` (`MoneyFormatter`, `BnNumeral`, `AppConfig` টেস্ট পাস), ইমুলেটরে EN/BN ও Light/Dark সুইচ।

---

### ফেজ ২: অথেন্টিকেশন, ডিভাইস লিমিট ও রোল সেশন

- **API:** `/auth/otp`, `/auth/otp/verify`, `/auth/login`, `/auth/register`, `/auth/forgot-password`, `/auth/reset-password`, `/auth/logout`, `/email/verify-code`, `/phone/otp`, `/phone/verify`, `GET /me`, `GET/DELETE /me/devices`।
- `DeviceIdService`: সিকিউর স্টোরেজে স্থায়ী UUID + `platform: 'android'`।
- এরর হ্যান্ডলিং: `429` (OTP ৬০ সেকেন্ড কাউন্টডাউন), `422 device_limit_exceeded` (সর্বোচ্চ ৩ ডিভাইস সীমা বার্তা), `403` (`suspended`/`banned`), `401` অটো-লগআউট।
- **ভেরিফিকেশন গেট:** OTP লগইন, ইমেইল লগইন, ভুল OTP এরর, অ্যাপ রিস্টার্টে সেশন টিকে থাকা, লগআউটে টোকেন ক্লিয়ার।

---

### ফেজ ৩: পাবলিক ক্যাটালগ ও ডিসকভারি (`guest` + `reader`)

- ৪-ট্যাব Bottom Navigation (`হোম`, `খুঁজুন`, `লাইব্রেরি`, `অ্যাকাউন্ট`) — `GoRouter` `StatefulShellRoute` দিয়ে।
- স্ক্রিন: Home (Continue Reading, ক্যাটাগরি চিপ, ফ্রি বই, প্রিমিয়াম, নতুন বই + ফ্রি ইউজারের জন্য AdMob প্লেসহোল্ডার স্লট যা প্রিমিয়ামে লুকানো), Browse/Filter, Search (বাংলা + ট্রান্সলিটারেশন), Book Detail (`LV-002`), Series Detail, Author Profile।
- সব `BookCard`-এ ২:৩ ফিক্সড রেশিও, শিমার লোডিং, এম্পটি স্টেট ও অফলাইন রিট্রাই।
- **ভেরিফিকেশন গেট:** গেস্ট অবস্থায় সব স্ক্রিন ব্রাউজ, বাংলা সার্চ, ৩৬০px ছোট স্ক্রিনে ০ ওভারফ্লো।

---

### ফেজ ৪: লাইব্রেরি ও অনলাইন WebView রিডার (`reader` কোর)

- **My Library:** ট্যাব (`কেনা বই`, `প্রিমিয়াম`, `ফ্রি`, `সমাপ্ত`), প্রগ্রেস বার ও রিড/লিসেন অ্যাকশন।
- **অনলাইন WebView রিডার:** `POST /api/v1/reader-session` দিয়ে সাইনড URL নিয়ে `webview_flutter`-এ ওয়েব রিডার (`epub.js` + `PDF.js`) লোড।
- **নিরাপত্তা:** পেইড বইয়ে Android `FLAG_SECURE` এনাবল (স্ক্রিনশট/রেকর্ডিং ব্লক), ফ্রি বইয়ে নয়। রিডারের ভেতরে ০ বিজ্ঞাপন।
- **বুক নোটবুক ও ডিকশনারি:** হাইলাইট (৪ রঙ), বুকমার্ক, নোট লিস্ট/ডিলিট (`/bookmarks`, `/highlights`, `/notes`), বাংলা-ইংরেজি ডিকশনারি (`/dictionary`)।
- **ভেরিফিকেশন গেট:** ফ্রি বই পড়া, পেইড বইয়ে স্যাম্পল লক, কেনা বইয়ে পূর্ণ অ্যাক্সেস ও ওয়েব-অ্যাপ প্রগ্রেস সিঙ্ক।

---

### ফেজ ৫: অডিওবুক প্লেয়ার, অফলাইন ডাউনলোড ও অফলাইন EPUB রিডার

- **অডিওবুক প্লেয়ার (`just_audio` + `audio_service`):** সাইনড চ্যাপ্টার স্ট্রিম (HTTP Range 206 সিকিং), প্লে/পজ, ±১৫ সেকেন্ড, ০.৭৫×–২× স্পিড, স্লিপ টাইমার, লক-স্ক্রিন মিডিয়া কন্ট্রোল, বটম মিনি-প্লেয়ার, প্রতি ৩০ সেকেন্ড ও চ্যাপ্টার পরিবর্তনে `/audiobook-progress` সিঙ্ক। ০ বিজ্ঞাপন।
- **অফলাইন ডাউনলোড ম্যানেজার:** `POST /api/v1/books/{slug}/offline-download` দিয়ে ওয়াটারমার্কড EPUB শুধু `getApplicationSupportDirectory()` (অ্যাপ-প্রাইভেট ফোল্ডার)-এ সেভ (ফাইল ম্যানেজার থেকে অদৃশ্য)। প্রিমিয়াম মেয়াদ শেষ হলে অফলাইন প্রিমিয়াম বই লক হবে।
- **অফলাইন EPUB রিডার আর্কিটেকচার (গুরুত্বপূর্ণ):** ইন্টারনেট না থাকলে রিমোট `/reader/{slug}` লোড হবে না। তাই অ্যাপে `dart:io` দিয়ে একটি লোকাল `127.0.0.1` এফিমেরাল HTTP সার্ভার চালিয়ে `assets/reader/`-এর বান্ডেলড `epub.js` + `NotoSerifBengali` এবং অ্যাপ-প্রাইভেট ফোল্ডারের লোকাল EPUB ফাইল WebView-তে রেন্ডার করতে হবে।
- **অফলাইন প্রগ্রেস সিঙ্ক কিউ (`sqflite`):** অফলাইনে পড়া শেষ করলে প্রগ্রেস ও বুকমার্ক লোকাল কিউতে সেভ হবে এবং ইন্টারনেট ফিরলেই (`connectivity_plus`) অটোমেটিক `POST /api/v1/reading-progress`-এ সিঙ্ক হবে।
- **ভেরিফিকেশন গেট:** এরোপ্লেন মোড চালু করে ডাউনলোড করা বই পড়া, প্রগ্রেস সেভ হওয়া এবং ইন্টারনেট চালু করলে সার্ভারে সিঙ্ক হওয়া; ব্যাকগ্রাউন্ডে অডিও চলা ও সিকিং।

---

### ফেজ ৬: পেমেন্ট, অ্যাকাউন্ট ব্যালেন্স ও সাবস্ক্রিপশন

- `ENABLE_IN_APP_PAYMENT == false` (`play` ফ্লেভার): পেইড বই ও প্রিমিয়াম পেজে কোনো এক্সটার্নাল পেমেন্ট/TrxID না দেখিয়ে পরিষ্কার Reader-App বার্তা ("আপনার লাইব্রেরিতে যুক্ত বই এখানে পড়ুন")।
- `ENABLE_IN_APP_PAYMENT == true` (`direct` ফ্লেভার): কুপন ভ্যালিডেশন, অর্ডার তৈরি, ম্যানুয়াল bKash/Nagad TrxID সাবমিট (ডাইনামিক মার্চেন্ট নম্বরসহ), ভুল TrxID সংশোধন (`fix-trx`), অ্যাকাউন্ট ব্যালেন্স দিয়ে পেমেন্ট (`pay-wallet`), টপ-আপ, গিফট পাঠানো/রিডিম, এবং প্রিন্ট-অন-ডিমান্ড / প্রিন্ট-PDF অর্ডার।
- **অ্যাকাউন্ট ব্যালেন্স স্ক্রিন (`/wallet`):** লেবেল সর্বদা **"অ্যাকাউন্ট ব্যালেন্স"** / **"Account Balance"** (কখনো `"wallet"` নয়), লেজার হিস্ট্রি।
- `verified.purchase` (`403`) এরর এলে সরাসরি ইমেইল/ফোন ভেরিফিকেশন স্ক্রিনে নিয়ে যাওয়া।
- **ভেরিফিকেশন গেট:** কুপন → অর্ডার → TrxID → Pending → অ্যাডমিন ভেরিফাই → অ্যাপ লাইব্রেরিতে অটো আনলক।

---

### ফেজ ৭: এনগেজমেন্ট, অ্যাকাউন্ট, পুশ নোটিফিকেশন ও Play Store কমপ্লায়েন্স

- **এনগেজমেন্ট:** উইশলিস্ট, কালেকশন (তৈরি/রিঅর্ডার/ডিলিট), রিভিউ, রিডিং স্ট্যাটস ও গোল, ভোকাবুলারি ও ফ্ল্যাশকার্ড কুইজ, কোট-কার্ড শেয়ার, নোটিফিকেশন ইনবক্স, রেফার অ্যান্ড আর্ন, বুক ক্লাব।
- **অ্যাকাউন্ট ও সাপোর্ট:** প্রোফাইল এডিট, পাসওয়ার্ড পরিবর্তন, ভাষা ও বাংলা সংখ্যা টগল, ৩-ডিভাইস তালিকা ও রিভোক, সাপোর্ট টিকিট লিস্ট + রিপ্লাই থ্রেড, বই রিপোর্ট (`POST /reports`), এবং **অ্যাকাউন্ট ডিলিশন (`DELETE /api/v1/me` — ডাবল কনফার্মেশনসহ)**।
- **পুশ নোটিফিকেশন (FCM):** লগইনের পর FCM টোকেন রেজিস্টার ও নোটিফিকেশন ট্যাপ করলে নির্দিষ্ট স্ক্রিনে ডিপ লিংক।
- **ভেরিফিকেশন গেট:** প্রতিটি ফিচারে EN/BN ও ৩৬০px ওভারফ্লো চেক; অ্যাকাউন্ট ডিলিট ফ্লো টেস্ট।

---

### ফেজ ৮ (ঐচ্ছিক): Author Studio Lite

- `roles`-এ `author` থাকলে প্রোফাইলে **"অথর স্টুডিওতে যান"** অপশন দেখাবে; পেন্ডিং আবেদন থাকলে `GET /api/v1/author/application` দিয়ে স্ট্যাটাস দেখাবে।
- ড্যাশবোর্ড KPI, বইয়ের স্ট্যাটাস, আয় ও সাবস্ক্রিপশন পুল শেয়ার, পে-আউট হিস্ট্রি ও রিকোয়েস্ট। বই আপলোড/এডিটের জন্য ওয়েব Author Studio ব্রাউজারে খুলবে।

---

### ফেজ ৯: ডিপ লিংক, সিকিউরিটি হার্ডেনিং ও রিলিজ (APK / Play Store AAB)

1. **Android Build Flavors:** `play` (`ENABLE_IN_APP_PAYMENT=false`) ও `direct` (`ENABLE_IN_APP_PAYMENT=true`)।
2. **অ্যাপ আইকন ও স্প্ল্যাশ স্ক্রিন:** `flutter_launcher_icons` + `flutter_native_splash` (Quiet Daylight `#0F5C73` ফোল্ডেড-পেজ লোগো)।
3. **ডিপ লিংক (Android App Links):** `https://vynixcore.top/books/{slug}`, `/bn/books/{slug}`, `/gifts/redeem` সরাসরি অ্যাপে ওপেন হওয়া (`public/.well-known/assetlinks.json`)।
4. **নেটওয়ার্ক ও বিল্ড সিকিউরিটি:**
   - Release-এ `usesCleartextTraffic="false"` (শুধু HTTPS)।
   - R8/ProGuard minify + shrinkResources চালু (`flutter build appbundle --release` এবং `flutter build apk --release --split-per-abi`)।
   - রিলিজ Keystore (`upload-keystore.jks`) গিট রিপোর **বাইরে** নিরাপদ ব্যাকআপে রাখুন, `key.properties` গিট-ইগনোর করুন।
5. **প্রি-রিলিজ চেকলিস্ট:** `flutter analyze` (০ ইস্যু), `flutter test` (১০০% পাস), ফিজিক্যাল ফোনে রিলিজ APK ইন্সটল করে গেস্ট → লগইন → পড়া → অডিও → অফলাইন → চেকআউট → লগআউট স্মোক টেস্ট।

---

## ৫. AI-কে ধাপে ধাপে কীভাবে ইনস্ট্রাকশন দেবেন (Prompting Playbook)

### ৫.১ ভুল কমানোর ৭টি গোল্ডেন রুল

1. **একবারে মাত্র ১টি ফেজ (বা ১টি মডিউল) দিন:** কখনো এক প্রম্পটে ২–৩টি ফেজ দেবেন না।
2. **ব্যাকএন্ড ফাইল আগে পড়তে বলুন:** AI যেন অনুমান করে JSON কী না বানায়, তাই প্রম্পটে নির্দিষ্ট Laravel Controller ফাইলগুলোর নাম উল্লেখ করুন।
3. **কোড শেষে বাধ্যতামূলক গেট দিন:** প্রতিটি প্রম্পটে লিখুন — *"কাজ শেষে `flutter analyze` ও `flutter test` চালিয়ে আউটপুট দেখাও; ০ এরর না হওয়া পর্যন্ত শেষ বোলো না।"*
4. **ডিজাইন কনফ্লিক্ট মনে করিয়ে দিন:** প্রতিটি UI প্রম্পটে লিখুন — *"শুধু `stitch-docs/design/web/DESIGN.md`-এর Quiet Daylight রঙ (`#F6F8FA`, `#0F5C73`, `#5B6AD0`) ব্যবহার করো; পুরনো বেগুনি রঙ নয়।"*
5. **বিজনেস গার্ডরেল রিপিট করুন:** *"টাকা integer poisha, লেবেল 'অ্যাকাউন্ট ব্যালেন্স' ('wallet' নয়), বাংলায় সর্বদা 'আপনি', রিডার/অডিওবুকে ০ বিজ্ঞাপন।"*
6. **হাতে-কলমে টেস্ট করে তবেই কমিট ও পরের ফেজে যান:** ইমুলেটর/ফোনে ক্লিক করে যাচাই না করে পরের ফেজে যাবেন না।
7. **প্রতি ২–৩ ফেজ পর `/compact` বা নতুন চ্যাট ব্যবহার করুন:** নতুন চ্যাটে নিচের **হ্যান্ডঅফ প্রম্পট** দিয়ে শুরু করুন।

---

### ৫.২ প্রতিটি ফেজের রেডিমেড AI প্রম্পট (কপি-পেস্ট করে ব্যবহার করুন)

#### প্রম্পট ০ (ফেজ ০ — ব্যাকএন্ড API প্রস্তুতি)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ০ (ব্যাকএন্ড API প্রস্তুতি) ইমপ্লিমেন্ট করো।
আগে `AGENTS.md`, `laravel/routes/api.php`, `ReaderWebController.php`, `AudiobookController.php`, `BillingController.php` এবং `SupportWebController.php` পড়ো।

ফেজ ০-এর সবগুলো আইটেম (WebView reader-session signed handoff, `/health` app-config/maintenance fields, `DELETE /me`, password/forgot/reset, FCM token + `X-Device-Id`, `/me/library` enrichment + `/orders/{order}`, audio HTTP Range 206, dynamic merchant accounts, support ticket GET/reply, `POST /reports`, collection/vocabulary/author-application endpoints) ধাপে ধাপে ইমপ্লিমেন্ট করো।
প্রতিটির জন্য Pest feature test লেখো এবং `php artisan test` ১০০% পাস করিয়ে রিপোর্ট দাও।
```

#### প্রম্পট ১ (ফেজ ১ — Flutter ফাউন্ডেশন ও থিম)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ১ (Foundation) `android-app/learnvow-flutter/`-এ ইমপ্লিমেন্ট করো।
আগে `AGENTS.md` এবং `stitch-docs/design/web/DESIGN.md` পড়ো (শুধু Quiet Daylight `#F6F8FA`, `#0F5C73`, `#5B6AD0`, ডার্ক `#0B1117`, `#56C2DE`; পুরনো violet/coral রঙ নয়)।

কাজের তালিকা:
1. Flutter প্রজেক্ট সেটআপ (`com.learnvow.app`), নিরাপদ `.gitignore`, এবং প্ল্যানের সেকশন ৩.১-এর কোর প্যাকেজ ও ৩.২-এর ফোল্ডার স্ট্রাকচার তৈরি।
2. `AppConfig` (`API_BASE_URL`, `ENABLE_IN_APP_PAYMENT`), `DioClient` (`Accept-Language`, `X-Device-Id`, Bearer interceptor), `MoneyFormatter` (integer poisha), `BnNumeral` এবং EN/BN `.arb` লোকালাইজেশন (`আপনি`, `"অ্যাকাউন্ট ব্যালেন্স"`)।
3. `NotoSansBengali`, `NotoSerifBengali`, `Inter`, `JetBrainsMono` লোকাল ফন্ট কনফিগার করো।
4. Splash + Onboarding (EN/BN পছন্দ) + `/api/v1/health` মেইনটেন্যান্স ও ভার্সন চেক স্ক্রিন বানাও।

শেষে `flutter analyze` ও `flutter test` চালিয়ে ০ এরর নিশ্চিত করো।
```

#### প্রম্পট ২ (ফেজ ২ — অথেন্টিকেশন ও ৩-ডিভাইস লিমিট)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ২ (Auth & Session) ইমপ্লিমেন্ট করো।
আগে `laravel/app/Http/Controllers/Api/V1/AuthController.php`, `DeviceController.php` এবং `laravel/routes/api.php` পড়ো — কোনো JSON ফিল্ড অনুমান করবে না।

OTP লগইন (৬০ সেকেন্ড cooldown), ইমেইল লগইন/রেজিস্টার, পাসওয়ার্ড রিসেট, ইমেইল/ফোন ভেরিফিকেশন, `DeviceIdService` (স্থায়ী UUID + `platform: 'android'`), `GET /me` (`roles`, `plan`, `status` আলাদা মডেল), `422 device_limit_exceeded`, `403 suspended/banned` এবং `401` অটো লগআউট বানাও।
শেষে `flutter analyze` ও unit test পাস করিয়ে টেস্ট করার স্টেপ বলো।
```

#### প্রম্পট ৩ (ফেজ ৩ — পাবলিক ক্যাটালগ ও ডিসকভারি)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৩ (Public Catalog & Discovery) ইমপ্লিমেন্ট করো।
আগে `laravel/app/Http/Controllers/Api/V1/CatalogController.php` ও সংশ্লিষ্ট API Resources পড়ো।

৪-ট্যাব Bottom Navigation (`হোম`, `খুঁজুন`, `লাইব্রেরি`, `অ্যাকাউন্ট`), Home (ফ্রি ইউজারের জন্য AdMob প্লেসহোল্ডার যা প্রিমিয়ামে লুকানো), Browse/Filter, Search (বাংলা + ট্রান্সলিটারেশন), Book Detail, Series এবং Author Profile বানাও।
সব কার্ডে ২:৩ কভার রেশিও, শিমার, এম্পটি স্টেট, রিট্রাই ও EN/BN স্ট্রিং নিশ্চিত করো।
শেষে `flutter analyze` ও widget test চালাও।
```

#### প্রম্পট ৪ (ফেজ ৪ — লাইব্রেরি ও অনলাইন WebView রিডার)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৪ (My Library & Online WebView Reader) ইমপ্লিমেন্ট করো।
আগে `BillingController::myLibrary`, `ReaderSyncController`, `DictionaryController` এবং `POST /api/v1/reader-session` পড়ো।

My Library (কেনা/প্রিমিয়াম/ফ্রি/সমাপ্ত ট্যাব), `webview_flutter` রিডার (`reader-session` signed URL, পেইড বইয়ে `FLAG_SECURE`, ০ বিজ্ঞাপন), Book Notebook (হাইলাইট/নোট/বুকমার্ক) এবং Dictionary বটম-শিট বানাও। রিডার বন্ধ করলে Home ও Library প্রগ্রেস রিফ্রেশ হবে।
শেষে `flutter analyze` ও `flutter test` পাস করাও।
```

#### প্রম্পট ৫ (ফেজ ৫ — অডিওবুক, অফলাইন ডাউনলোড ও অফলাইন EPUB রিডার)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৫ (Audiobook, Offline Downloads & Offline EPUB Reader) ইমপ্লিমেন্ট করো।
আগে `AudiobookController.php` ও `OfflineDownloadController.php` পড়ো।

1. `just_audio` + `audio_service` ব্যাকগ্রাউন্ড অডিও প্লেয়ার (±১৫s, ০.৭৫×–২× স্পিড, স্লিপ টাইমার, লক-স্ক্রিন কন্ট্রোল, মিনি প্লেয়ার, ৩০s প্রগ্রেস সিঙ্ক, ০ বিজ্ঞাপন)।
2. Offline Download Manager (ওয়াটারমার্কড EPUB শুধু `getApplicationSupportDirectory()`-এ সেভ, ৩-ডিভাইস লিমিট হ্যান্ডলিং)।
3. অফলাইন EPUB রিডার: `127.0.0.1` লোকাল HTTP সার্ভার + `assets/reader/`-এর বান্ডেলড `epub.js` ও বাংলা ফন্ট দিয়ে ইন্টারনেট ছাড়াই ডাউনলোড করা বই পড়া।
4. `sqflite` অফলাইন প্রগ্রেস সিঙ্ক কিউ (`connectivity_plus` দিয়ে নেট ফিরলেই সিঙ্ক)।

শেষে `flutter analyze` ও `flutter test` পাস করাও।
```

#### প্রম্পট ৬ (ফেজ ৬ — পেমেন্ট, অ্যাকাউন্ট ব্যালেন্স ও সাবস্ক্রিপশন)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৬ (Billing, Account Balance & Subscriptions) ইমপ্লিমেন্ট করো।
আগে `BillingController.php` ও `PrintController.php` পড়ো।

`ENABLE_IN_APP_PAYMENT` ফ্ল্যাগ মানো (`false` হলে Play Store Reader-App স্টেট; `true` হলে পূর্ণ bKash/Nagad ম্যানুয়াল TrxID চেকআউট, কুপন, Fix TrxID, Pay with Account Balance, টপ-আপ, সাবস্ক্রিপশন, গিফট ও প্রিন্ট অর্ডার)।
লেবেল সর্বদা "অ্যাকাউন্ট ব্যালেন্স" / "Account Balance", টাকা integer poisha, `verified.purchase` এররে ভেরিফিকেশন ফ্লো।
শেষে `flutter analyze` ও `flutter test` পাস করাও।
```

#### প্রম্পট ৭ (ফেজ ৭ — এনগেজমেন্ট, অ্যাকাউন্ট, FCM ও Play Store কমপ্লায়েন্স)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৭ (Engagement, Account, Push & Compliance) ইমপ্লিমেন্ট করো।
আগে `EngagementController.php`, `AccountProfileController.php`, `SupportWebController.php` ও `DeviceController.php` পড়ো।

Wishlist, Collections, Reading Stats/Goals, Vocabulary Quiz, Quote Card share, Notifications, Refer & Earn, Book Clubs, Profile/Language/Numerals, 3-Device Revoke, Support Tickets (list/create/thread/reply), Book Reports, FCM token registration এবং Account Deletion (`DELETE /api/v1/me` ডাবল কনফার্মেশনসহ) বানাও।
শেষে `flutter analyze` ও `flutter test` পাস করাও।
```

#### প্রম্পট ৮ (ফেজ ৮ — ঐচ্ছিক Author Studio Lite)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৮ (Author Studio Lite) ইমপ্লিমেন্ট করো।
আগে `AuthorStudioController.php` ও `AuthorApplicationController.php` পড়ো।
শুধু `author` রোল থাকলে প্রোফাইলে "অথর স্টুডিও" দেখাও (ড্যাশবোর্ড, বইয়ের স্ট্যাটাস, আয়, রিডিং শেয়ার, পে-আউট হিস্ট্রি/রিকোয়েস্ট; আপলোডের জন্য ওয়েব লিংক)।
শেষে `flutter analyze` ও `flutter test` পাস করাও।
```

#### প্রম্পট ৯ (ফেজ ৯ — ডিপ লিংক, ফ্লেভার ও রিলিজ বিল্ড)
```text
`docs/13-flutter-app-plan.md`-এর ফেজ ৯ (Deep Links, Build Flavors & Release Hardening) ইমপ্লিমেন্ট করো।
Android `play` (`ENABLE_IN_APP_PAYMENT=false`) ও `direct` (`ENABLE_IN_APP_PAYMENT=true`) ফ্লেভার, Quiet Daylight লঞ্চার আইকন ও স্প্ল্যাশ স্ক্রিন, Android App Links, release `usesCleartextTraffic="false"`, R8/ProGuard কনফিগ এবং `key.properties.example` সেটআপ করো।
শেষে `flutter analyze`, `flutter test` এবং debug/release বিল্ড চেক করে রিপোর্ট দাও।
```

---

### ৫.৩ বাগ রিপোর্ট প্রম্পট (যেকোনো সমস্যা হলে)
```text
ফেজ [X]-এ একটি বাগ পাওয়া গেছে:
- স্ক্রিন/ফ্লো: [...]
- কী করলাম: [...]
- কী হলো (Actual): [এরর মেসেজ / লগ]
- কী হওয়ার কথা (Expected): [...]

আগে সংশ্লিষ্ট Laravel API রেসপন্স ও Flutter মডেল মিলিয়ে রুট কজ বের করো। সমাধানের আগে ১–২ লাইনে কারণ বলো, তারপর ফিক্স করে `flutter analyze` ও টেস্ট চালিয়ে ভেরিফাই করো।
```

### ৫.৪ নতুন চ্যাট শুরু করলে হ্যান্ডঅফ প্রম্পট
```text
আমরা `docs/13-flutter-app-plan.md` অনুযায়ী LearnVow-এর Flutter অ্যাপ (`android-app/learnvow-flutter/`) বানাচ্ছি।
আগে `AGENTS.md`, `stitch-docs/design/web/DESIGN.md` (Quiet Daylight) এবং `docs/13-flutter-app-plan.md` পড়ে নাও।
ইতিমধ্যে ফেজ [০ থেকে N] শেষ ও কমিট করা হয়েছে। এখন ফেজ [N+1] শুরু করো — আগের কোনো কাজ না ভেঙে শুধু এই ফেজটি করো।
```
