# LearnVow Flutter Android App - Implementation Plan

## Goal

Build `docs/13-flutter-app-plan.md` end-to-end: the Laravel Phase 0 API additions plus the Android Flutter app in `android-app/learnvow-flutter/` (`com.learnvow.app`) with Quiet Daylight theming, EN/BN localization, reader/offline/audiobook/billing/account/engagement/Author Lite features, `play` and `direct` flavors, tests, and installable APK artifacts.

Out of scope: iOS, admin/super-admin/support/print-partner mobile apps, live AdMob ad SDK integration (placeholder slots only), and replacing the existing web Author Studio upload UI.

## Locked constraints

- Design tokens only from `stitch-docs/design/web/DESIGN.md` (Quiet Daylight): `#F6F8FA`, `#FFFFFF`, `#EDF2F6`, `#DCE4EC`, `#111827`, `#526071`, `#0F5C73`, `#5B6AD0`, dark `#0B1117`/`#121B24`/`#56C2DE`, reader sepia `#F2EAD7`. Never use `stitch-docs/design/DESIGN.md` violet/coral colors.
- Money is integer poisha. Flutter formats server values only; never calculates discounts, totals, shares, or uses `double` for money.
- Labels: `"Account Balance"` / `"অ্যাকাউন্ট ব্যালেন্স"` only; formal Bengali `আপনি`; Bengali numerals on both sides of ratios when enabled.
- Role, plan, and status are separate fields and separate UI chips.
- No ads in reader or audiobook player. Ad placeholder slots appear only on Home/Browse for guest/free users and disappear for Premium.
- `play` flavor hides all external bKash/Nagad payment CTAs; `direct` flavor exposes full manual TrxID checkout, top-up, subscription, gifts, and print flows.
- Every authenticated mobile request sends `Authorization: Bearer ...` plus `X-Device-Id`, `X-Device-Platform: android`, `X-Device-Name`, `Accept-Language`.
- Never expose raw storage paths; never log tokens/TrxIDs/personal data; never commit `.env`, `key.properties`, `*.jks`, APK/AAB, or `google-services.json`.
- `AGENTS.md` remains product law; no phase may break existing Laravel tests.

## Preflight findings, gaps, and decisions

Verified locally:

- Flutter SDK is at `C:\dev\flutter\bin\flutter.bat`, version `3.32.8`, bundled Dart `3.8.1`. Pin packages to versions pub resolves for Dart 3.8; do not blindly take 2026-latest versions that require a newer SDK.
- JDK 24 and Android Studio JBR exist. `C:\Users\zahid\AppData\Local\Android\Sdk` is currently empty, so `flutter doctor` will fail the Android toolchain check.
- `android-app/learnvow-flutter/` exists but is empty; no `pubspec.yaml` exists yet.
- `laravel/routes/api.php` currently lacks most Phase 0 endpoints listed in `docs/13-flutter-app-plan.md`.
- The working tree is on `main` with staged/unrelated changes (`.credential/credential.txt`, Filament/Blade/docs files). Do not discard or commit them. Create `feat/flutter-app`, stage only files created or edited for this work, and commit in conventional sub-commits.

Decisions for gaps in the plan document:

1. **Android SDK**: install Android command-line tools into the expected SDK directory, then `platform-tools`, `platforms;android-35`, `build-tools;35.0.0`; accept licenses; run `flutter doctor --android-licenses`. If installation is impossible due to network/permissions, stop only after completing all non-Android code/tests and report the exact blocker.
2. **Signing**: never invent or commit an upload key. If `android/key.properties` is absent, verify release compilation with the Flutter template debug-signing fallback only as a non-distributable build and report that Play/direct production signing remains manual. Provide `key.properties.example` and keytool steps.
3. **Firebase/FCM**: add Firebase packages and a conditional `google-services` Gradle plugin only when `android/app/google-services.json` exists. Push must initialize safely or remain disabled when credentials are absent; local notifications and notification inbox still work. Never ship a fake `google-services.json`.
4. **AdMob**: implement a labeled `AdSlot` placeholder with no ad SDK; document adding real unit IDs later.
5. **Reader session**: use a 60-second one-time cache token plus Laravel signed URL handoff (`POST /api/v1/reader-session` -> signed web route -> web session login -> redirect to `/reader/{slug}?embed=1`). Guest free/sample reading uses the public web reader URL directly.
6. **X-Device-Id enforcement**: enforce strictly on Bearer-token requests only so existing web-session tests and APIs remain compatible. Login/OTP/register must prefer the header over body `device_id`. Mismatch between header and `device:<id>` token name returns 403.
7. **Password reset**: API uses Laravel's password broker. The email link points to the existing web reset URL; add `/reset-password/{token}` App Link support so the app can open the form and call `POST /auth/reset-password`. Browser fallback remains valid.
8. **Offline Premium expiry**: add `premium_ends_at` to `GET /me`; cache it locally and lock Premium-sourced offline downloads locally after expiry while owned/free downloads remain readable.
9. **Offline reader**: EPUB shell only (online WebView handles PDF.js). Dictionary works online; offline uses cached lookups and shows a clear offline message otherwise.
10. **Flavors**: Android product flavors `play` and `direct` plus checked-in JSON dart-define files. Wrapper commands always pair the correct flavor with its JSON file; `AppConfig` asserts consistency in debug.

---

## Phase 0 - Laravel API readiness (do first)

All new logic belongs in Services/Form Requests/Policies/Resources; add Pest feature tests for every item. Preserve existing response shapes unless adding fields.

### Backend contracts to implement

| Endpoint | Contract and rules |
|---|---|
| `GET /api/v1/health` | Keep existing `status: "ok"` and `version: "v1"` for existing tests. Add `min_android_version`, `latest_android_version`, `update_url`, `maintenance_mode`, `maintenance_message_en`, `maintenance_message_bn`, `features` (all `FeatureFlag::all()`), `server_time`. Values come from new `config/learnvow.php` `android` keys backed by env vars with safe defaults (`1.0.0`, maintenance off, bilingual messages). |
| `POST /api/v1/reader-session` | Auth + device header. Body: `book_slug` required, `chapter` optional int, `cfi` optional string. Reuse `ReaderService` and `EntitlementService`; allow free/sample-eligible access, reject `access_none` with 403. Store one-time payload in cache TTL 60s bound to user, book, device header. Return `{url, expires_at}` with signed route `reader.handoff`, `Cache-Control: no-store`. Rate-limit. |
| `GET /reader/session/{token}` (web, signed) | Validate signature and cached one-time token, consume it atomically, log in the bound user on the `web` guard, regenerate session, redirect only to the payload's slug with `embed=1` plus optional chapter/cfi. Second use/expired/tampered token fails 403/410. No open redirects. |
| Reader embed mode | `?embed=1` hides public site header/footer/upsell chrome in the reader view while preserving reader JS APIs and notebook/dictionary behavior. Verify existing reader JS still works; do not break normal web reader. |
| `X-Device-Id` middleware | New alias applied to the authenticated API group. For requests with a Bearer token: required, trimmed, 1-128 chars (else 422 `device_id_required` / validation error); if token name starts `device:`, header must match suffix (else 403 `device_mismatch`). Do not break session-authenticated web/API usage. |
| `GET /api/v1/me` | Keep existing fields; add `email_verified`, `phone_verified`, `email_verified_at`, `phone_verified_at`, `premium_ends_at` (active subscription trial/end timestamp or null), `country`. Solve `premium_ends_at` through BillingService/User methods, not controller math. |
| `DELETE /api/v1/me` | Auth + device header. Body `confirm_delete` must equal `DELETE`. Super Admin gets 403. Reuse existing self-deletion anonymization: audit log, revoke all tokens, revoke active devices, clear email/phone/google_id, rename, status banned, invalidate remember token. Return `{deleted: true}`. |
| `PUT /api/v1/me/password` | Auth + device header. `current_password` required + valid, `password` required confirmed + Laravel strong min-8 rule. Update hash, revoke all other tokens, keep current token. 422 on wrong current password. |
| `POST /api/v1/auth/forgot-password` | Public, throttled. Validate email. Always return generic 200 message (no account enumeration) and send Laravel reset link when user exists. |
| `POST /api/v1/auth/reset-password` | Public, throttled. `token`, `email`, `password` confirmed. Use Password broker; on success update hash, rotate remember token, revoke all Sanctum tokens. Return 200; invalid token 422. |
| `POST /api/v1/me/devices/fcm-token` | Auth + device header. Migration adds nullable `fcm_token` (string 255) and `fcm_token_updated_at` to `devices`. Body `token` required string max 255. Update the caller's non-revoked device matching the header; 404 if not registered. Logout clears the current device FCM token. |
| `GET /api/v1/me/library` | Paginate (default 12, max 48) with Laravel `data`/`links`/`meta`. Optional `tab=all|owned|premium|free|completed`; define tabs as: owned = source owned/gift; premium = source subscription or `is_subscription_included`; free = free/public-domain; completed = `progress_percent >= 99`. Each item keeps existing fields and adds `book_type`, `has_audiobook`, `covers`, `is_free`, `is_public_domain`, `is_subscription_included`, `expires_at`, `progress_percent`, `completed`. Exclude deleted books. |
| `GET /api/v1/orders/{order}` | Auth + `OrderPolicy::view`; load `items.book`, `payments`, `giftCode`. Return `{data: order}`. |
| Audiobook stream | `AudiobookController::streamChapter` returns `Accept-Ranges: bytes`; supports single `Range: bytes=start-end`, `bytes=start-`, `bytes=-suffix` with 206, correct `Content-Range`, `Content-Length`, `Content-Type`; invalid/unsatisfiable ranges return 416 with `Content-Range: bytes */size`. Keep entitlement and 3-device checks before any bytes. Full request returns 200. |
| Dynamic manual accounts | Replace every `config('learnvow.payments.manual_accounts')` response in `BillingController` with `AdminOperationsService::manualAccounts()`. Include `manual_accounts` in `GET /wallet` and `GET /subscriptions` so print/subscription screens always have current numbers. Verify subscription price/trial use dynamic plan/settings. |
| Support tickets API | `GET /support/tickets` (own tickets, latest, with last-message preview), `GET /support/tickets/{ticket}` (owner or staff policy; messages ordered oldest-first), `POST /support/tickets/{ticket}/reply` (owner-only reply, body 1-3000, creates reader message, reopens ticket). Reuse `SupportWebController`/service logic; do not expose other users' tickets. |
| `POST /api/v1/reports` | Auth + device header. Accept `book_slug` (or `book_id`), `reason` in `copyright,abuse,inappropriate,typo,other`, `details` 15-2000, optional `evidence_url`. Create `Report` with 48-hour SLA. Return 201 `{data:{id,status,sla_due_at}}`; rate-limit. |
| Collections CRUD | `PATCH /collections/{collection}` updates `name`, `description`, `is_public`; `DELETE /collections/{collection}` deletes only owner's collection. Enforce ownership in `LibraryEngagementService`; keep existing add/remove/reorder behavior. |
| Vocabulary delete | `DELETE /vocabulary/{entry}` owner-only; return `{deleted: true}`. |
| Author application status | `GET /api/v1/author/application` returns latest application public status for current user (`status`, `rejection_reason`, `submitted_at`, `approved_at`) or null, plus `can_apply` and current roles. Never expose KYC/bank/document paths. |

### Backend validation

- Add `laravel/tests/Feature/FlutterApiReadinessTest.php` (or split by concern) covering every endpoint above: auth/ownership, validation, device header missing/mismatch, reader-session single use/expiry/signature/session login, maintenance/version fields, account deletion/token revocation/super-admin block, password change/reset, FCM token save/clear, library pagination/tabs, order access, audio 206/416/content, dynamic accounts, ticket privacy/reply, report SLA, collection/vocabulary permissions, author application privacy.
- Run targeted tests first, then full `php artisan test`. Run Pint on changed PHP files and `php artisan route:list --path=api/v1` to confirm route protection.
- Add env/config defaults and example entries but no secrets.

---

## Flutter implementation

### 1. Scaffolding, config, and assets

- Run `flutter create --org com.learnvow --project-name learnvow_flutter --platforms android android-app/learnvow-flutter` (or equivalent) so package id is `com.learnvow.app`; verify generated files before editing.
- Create `.gitignore` covering `build/`, `.dart_tool/`, `local.properties`, `*.apk`, `*.aab`, `*.jks`, `key.properties`, `google-services.json`; add matching root ignores.
- Create flavor config files: `config/play.json` (`APP_FLAVOR=play`, `ENABLE_IN_APP_PAYMENT=false`, prod URL), `config/direct.json` (`direct`, `true`, prod URL), `config/dev.json` (direct, local emulator URL `http://10.0.2.2:8000/api/v1`), `config/dev-usb.json` (`http://127.0.0.1:8000/api/v1`). Add `tool/build_*.ps1` wrappers that pair flavor and define file.
- Add dependencies (let pub resolve Dart 3.8-compatible versions, commit `pubspec.lock`): `flutter_riverpod`, `go_router`, `dio`, `flutter_secure_storage`, `device_info_plus`, `uuid`, `webview_flutter`, `just_audio`, `audio_service`, `path_provider`, `path`, `sqflite`, `cached_network_image`, `flutter_localizations`, `intl`, `connectivity_plus`, `share_plus`, `url_launcher`, `package_info_plus`, `screen_protector`, `firebase_core`, `firebase_messaging`, `flutter_local_notifications`. Dev: `flutter_test`, `flutter_lints`, `mocktail`, `sqflite_common_ffi`, `image`, `flutter_launcher_icons`, `flutter_native_splash`, optional `integration_test`.
- Add `l10n.yaml`, `lib/core/l10n/app_en.arb`, `app_bn.arb`; run `flutter gen-l10n`. All user-visible strings in both locales from the first screen.
- Bundle OFL fonts in `assets/fonts/`: NotoSansBengali Regular/Medium/SemiBold/Bold, NotoSerifBengali Regular/Bold, Inter Regular/Medium/SemiBold/Bold, JetBrainsMono Regular. If static files are unavailable, use the official variable TTF with weight axis and document it; include license files. Never use runtime Google Fonts.
- Generate Quiet Daylight brand PNGs (emblem, adaptive foreground, splash, empty-state marks) with `tool/generate_brand_assets.dart` using `image`; configure launcher icons and native splash (`#0F5C73` background, folded-page emblem). Keep source SVG/script.
- Vendor pinned `epub.min.js`, `jszip.min.js`, and license files into `assets/reader/`; build `index.html` + CSS/JS shell for offline EPUB reading.
- Project structure under `lib/`: `main.dart`, `app.dart`, `core/{config,theme,network,storage,l10n,router,widgets,services}`, and `features/{onboarding,auth,catalog,library,reader,audiobook,billing,engagement,account,author_lite}`. Each feature: `models/`, `data/`, `providers/`, `screens/`, `widgets/` as needed.

### 2. Core platform layer

- `AppConfig`: compile-time `API_BASE_URL`, `APP_FLAVOR`, `ENABLE_IN_APP_PAYMENT`; release defaults to `https://vynixcore.top/api/v1`; assert flag matches flavor; expose `isDirect`.
- `AppColors`/`AppTheme`: full Quiet Daylight light/dark schemes, typography scale, pill buttons, 10-14px radii, 48dp targets, Bengali line-height/matra padding, JetBrains Mono for TrxIDs/codes, reader sepia palette inside reader only. Do not use legacy purple/coral.
- `BnNumeral` and `MoneyFormatter`: digit conversion, ratio/percent/number helpers, poisha -> `৳99`/`৳৯৯` (integer-only math for taka/poisha split), optional Bengali numerals. Unit tested.
- `SecureStorage`: token, device UUID, onboarding/locale/theme/numeral flags, cached user/profile, `premium_ends_at`.
- `DeviceIdService`: persistent UUID v4 in secure storage; device name from `device_info_plus`; platform `android`.
- `DioClient`: base URL, JSON headers, timeouts, interceptors adding Bearer, `X-Device-Id`, `X-Device-Name`, `X-Device-Platform`, `Accept-Language`; debug-only redacting logger; map errors to `ApiException` with status/errorCode/message/field errors/retryAfter/verification flags. 401 clears session once and routes to login; handle 403 suspended/banned, 422 `device_limit_exceeded`, 403 `requires_email_verification`/`requires_phone_verification`, 429 `retry_after`, 503/maintenance.
- `ConnectivityService` wraps `connectivity_plus`; `SyncService` listens for online transitions.
- Riverpod root providers for config/storage/device/dio/connectivity. `SessionController` (AsyncNotifier) restores `/me`, tracks guest/user/roles/plan/status and verification flags; exposes login/logout/refresh. `SettingsController` persists locale/theme/Bengali numerals (user choice always wins over IP). `AppHealthController` fetches `/health` and exposes maintenance, min/latest version, optional update; compare semver against `package_info_plus`.

### 3. Routing, navigation, and gates

- `go_router` with root splash/onboarding/auth routes, `StatefulShellRoute.indexedStack` for four tabs (`/home`, `/search`, `/library`, `/account`), and root-navigator full-screen routes for reader, audiobook, checkout, verification, and settings.
- Route inventory: onboarding; login/OTP/register/forgot/reset/verify email/verify phone; book detail/series/author/category/browse; reader + notebook; audiobook; wallet, subscription, checkout, orders, order detail, gifts, gift redeem, print orders; wishlist, collections + detail, stats, vocabulary, notifications, referrals, clubs + detail; profile, settings, devices, support list/create/thread, report; author lite dashboard/books/earnings/payouts/application.
- Redirects: unonboarded -> onboarding; protected routes -> login with return path; Author Lite -> account if not approved author; Play flavor checkout/payment routes -> informational Reader-App page. External deep links: `/books/:slug`, `/bn/books/:slug`, `/gifts/redeem`, `/reset-password/:token`; never force locale from URL/IP.
- Root route builder overlays blocking maintenance/force-update screens and optional update dialog; splash resolves onboarding + session + health before showing shell. Mini-player sits above the shell bottom bar; hidden when no audio loaded.
- Initialization: error boundary / `FlutterError.onError` + `PlatformDispatcher.onError` to friendly error view/logging, optional FCM init, audio service init, sync service start.

### 4. Feature screens and behavior

- **Onboarding/Splash**: Quiet Daylight emblem, EN/বাংলা explicit choice, persisted; splash checks health + session.
- **Auth**: OTP phone request/verify with 60s countdown driven by server `retry_after`/`resend_available_in`; email login/register; forgot/reset; email code verification; phone OTP verification; logout clears token, secure state, audio, WebView cookies, FCM token. Handle 403 blocked, 422 device limit, wrong OTP 422, 429.
- **Catalog**: Home rails (continue reading from library, category chips, free, premium/subscription, newest) built from `/books`, `/categories`, `/me/library`; Browse filters/sorts + infinite pagination; Search with Bengali/transliteration query, debounce, did-you-mean, empty/error/retry; Book Detail using `BookResource` and backend `cta` (cover, metadata, rating from real reviews only, price, free/audio/premium badges, wishlist, reviews, report, share, series/author links, print options); Series; Author profile with follow. All covers fixed 2:3, `cached_network_image` placeholders, skeletons, empty/error/offline retry. Ad placeholder only Home/Browse and only non-Premium.
- **Library**: tabs owned/premium/free/completed via `/me/library?tab=...`, pagination, progress bars, read/listen/download actions, pull-to-refresh; invalidation when returning from reader/player/checkout. Offline library subview from local metadata.
- **Online reader**: guest free/sample loads public `/reader/{slug}?embed=1`; authenticated loads `POST /reader-session` signed URL into `webview_flutter`. Restrict navigation to LearnVow reader paths; external links open in browser; no ads; loading/error/retry; enable `FLAG_SECURE` only for paid/not-free books via `screen_protector`, disable on dispose; refresh library/home on exit. Notebook screen: list/delete bookmarks/highlights, create/update notes; dictionary bottom sheet calls `/dictionary` with graceful offline/error. Reuse web reader's notebook/dictionary JS where present; otherwise expose native actions.
- **Offline downloads**: request `/books/{slug}/offline-download`; handle 200/202 (poll or retry with backoff), free direct URL, signed URL download with auth/device headers; save only under `getApplicationSupportDirectory()` via temp + atomic rename; validate EPUB magic/MIME/size; store metadata, cover file, source, premium flag, granted/expiry, checksum in SQLite; surface 3-device/revoked errors. Delete/refresh actions. Premium offline lock uses cached `premium_ends_at`.
- **Offline EPUB reader**: `OfflineReaderServer` on `127.0.0.1` ephemeral port with random URL token; serves only allowlisted bundled reader assets, fonts, and the requested app-private EPUB; reject traversal, unknown paths, non-GET/HEAD, token mismatch; close on dispose and app background/exit as appropriate. `assets/reader/index.html` uses bundled epub.js + JSZip, Noto Serif Bengali from local server, quiet/sepa/dark/white themes, font size, line height, margins, TOC, search, bookmarks, highlights, word-tap dictionary hook, progress CFI; bridges events to Flutter via JS channel. Queue progress/bookmarks/highlights/deletes in SQLite when offline and flush via `/reading-progress`, `/bookmarks`, `/highlights` on reconnect; last-write-wins/upsert, idempotent retries, no duplicate sends.
- **Audiobook**: `audio_service` handler + `just_audio`; fetch `/books/{slug}/audiobook/chapters`; play signed URLs, refresh expired URLs on 403/error preserving position; play/pause, ±15s, 0.75x-2x, sleep timer, chapter list, lock-screen/notification controls, foreground service; sync `/audiobook-progress` every 30s and on chapter change/pause; mini-player; zero ads; handle no-audio/locked chapters.
- **Billing**: `ENABLE_IN_APP_PAYMENT` gate everywhere. Direct: coupon validation, order creation (book/gift/wallet top-up/subscription), manual TrxID with dynamic `manual_accounts`, fix TrxID, pay from balance, top-up presets from `/wallet`, subscription trial/renew/auto-renew/cancel, gifts send/history/redeem, print POD + print PDF orders and PDF download/share. Render only server totals/breakdowns; use `MoneyFormatter`. Account Balance screen uses the locked label and shows ledger. 403 verification flags route to verify screens and resume; duplicate/invalid TrxID messages shown clearly. Play: informational Reader-App page with no external payment CTA/links.
- **Engagement**: wishlist; collections create/edit/delete/reorder/add/remove; reviews submit; reading stats + goal update; vocabulary list/delete + flashcard quiz; quote-card share via `share_plus`; notifications inbox/read/read-all; refer & earn; book clubs list/detail/create/join/leave/post subject to health feature flags; hide/disable feature-flagged screens gracefully.
- **Account/support/compliance**: profile edit; language/numerals/theme; change password; 3-device list/revoke with current device marker; support tickets list/create/thread/reply; report book; double-confirmed account deletion (dialog + typed `DELETE` + final confirm) calling `DELETE /me`, then full local wipe/logout; verify email/phone.
- **Push**: optional Firebase init; request Android 13 notification permission; register FCM token via `/me/devices/fcm-token` after login and on refresh; local notification channel; tap handler maps notification/deep-link payload to router; disable cleanly if Firebase config missing.
- **Author Lite**: if roles contains `author`, show Author Studio entry; dashboard KPI, books/status, earnings, monthly reading shares, payout history/request with server minimum; browser link for uploads/editing. Non-author shows application status from `/author/application` and web apply link.

### 5. Android configuration

- `applicationId com.learnvow.app`; compile/target SDK 35; min SDK compatible with all resolved plugins (use 23+).
- Product flavors `play` and `direct`; same applicationId (document that switching requires uninstall); no debug suffixes that break App Links.
- Manifest permissions: INTERNET, ACCESS_NETWORK_STATE, POST_NOTIFICATIONS, FOREGROUND_SERVICE, FOREGROUND_SERVICE_MEDIA_PLAYBACK, WAKE_LOCK; audio_service service/receiver declarations; no storage permissions (app-private storage only).
- Network security: release base cleartext false; loopback-only cleartext allowance for `127.0.0.1`/`localhost` offline reader; debug cleartext allowance for `10.0.2.2`, `127.0.0.1`, and LAN dev hosts. Keep `usesCleartextTraffic="false"` in main manifest; debug manifest overrides.
- App Links intent filters for `https://vynixcore.top`: `/books/`, `/bn/books/`, `/gifts/redeem`, `/reset-password/` with `autoVerify=true`. Create `laravel/public/.well-known/assetlinks.json` with the real release SHA-256 fingerprint when available; otherwise generate a clearly marked template and document replacement.
- R8/minify/shrinkResources for release with ProGuard rules for plugins; desugaring if required by notifications.
- Release signing reads `android/key.properties` (gitignored); add `key.properties.example`; never fallback silently in production scripts.
- `flutter_launcher_icons` + `flutter_native_splash` generated assets for Quiet Daylight emblem.

---

## Validation and build verification

### Commands and gates

1. Backend: targeted Pest tests, full `php artisan test`, Pint on changed files, `php artisan route:list --path=api/v1`, config cache check.
2. Flutter static: `flutter pub get`, `flutter gen-l10n`, `dart format --output=none --set-exit-if-changed lib test tool`, `flutter analyze` (zero issues).
3. Flutter tests: `flutter test` covering:
   - unit: `BnNumeral`, `MoneyFormatter` (poisha edge cases), `AppConfig`/flavor assertions, API error mapping, OTP cooldown, models parsing, offline sync queue (sqflite ffi), download/premium-lock logic, local reader server token/traversal, notification/deep-link mapping, direct/play feature gate;
   - widget: theme light/dark, onboarding, BookCard 2:3, home ads hidden for premium, play-flavor payment hide, direct checkout server-total rendering, 360px overflow checks, account delete double confirmation, offline lock state, reader/audiobook zero-ad checks, empty/error/retry states;
   - use fake repositories via Riverpod overrides; no real network or production data.
4. Builds (adjust wrapper names):
   - `flutter build apk --debug --flavor direct --dart-define-from-file=config/direct.json` (debug-signed installable APK pointing at production API for phone smoke).
   - `flutter build apk --release --flavor direct --dart-define-from-file=config/direct.json --split-per-abi` when signing exists.
   - `flutter build apk --release --flavor play --dart-define-from-file=config/play.json --split-per-abi` when signing exists.
   - `flutter build appbundle --release --flavor play --dart-define-from-file=config/play.json` when signing exists.
   - If no keystore: attempt the release build with template debug fallback only to catch compile/minify errors, label it non-distributable, and do not present it as a Play/direct production artifact.
5. Run debug build on emulator/physical device if available; verify EN/BN, light/dark, 360px, guest browse, login, reader, audio, offline airplane mode + reconnect sync, direct checkout/pending, Play notice, logout. Do not create random records in production; use staging/test accounts.

### Expected artifacts

- Debug APK: `android-app/learnvow-flutter/build/app/outputs/flutter-apk/app-direct-debug.apk` (exact filename confirmed after build).
- Direct release APK(s): `build/app/outputs/flutter-apk/app-direct-release.apk` or `app-direct-release-<abi>.apk`.
- Play release APK(s): `build/app/outputs/flutter-apk/app-play-release.apk` or split variants.
- Play AAB: `build/app/outputs/bundle/playRelease/app-play-release.aab`.
- Report actual generated paths after the build; do not assume names.

### Install on phone notes to include in final report

- Enable Developer Options and USB debugging; connect and authorize RSA prompt; `adb devices`.
- `adb install -r <apk-path>`; launch `adb shell monkey -p com.learnvow.app 1` or `adb shell am start -n com.learnvow.app/.MainActivity`. If installing a copied APK on phone, allow "Install unknown apps" for the file manager.
- `play` and `direct` share the application ID; uninstall the other build before switching.
- For local backend on USB: `adb reverse tcp:8000 tcp:8000` and use the `dev-usb` debug build; production release refuses HTTP.
- Android 13+ asks notification permission; media playback notifications require the foreground-service permission already declared.
- App Links only open automatically after `assetlinks.json` with the installed signing certificate SHA-256 is deployed; test with `adb shell pm verify-app-links --re-verify com.learnvow.app` and `adb shell pm get-app-links com.learnvow.app`.

---

## Manual steps and known blockers to report

- Bootstrap Android SDK/license acceptance if the implementation environment still lacks it; without it APK builds cannot be verified.
- Production/Play signing keystore creation and secure backup are owner actions; provide `key.properties.example` and commands.
- Publish `laravel/public/.well-known/assetlinks.json` with the real release certificate fingerprint and deploy it before verified App Links work.
- Provide Firebase `google-services.json` for real push; until then push remains disabled while notification inbox/local notifications work.
- Provide AdMob app/ad unit IDs later if replacing placeholders; never place ads in reader/player.
- Real-device smoke for manual TrxID verification requires an admin/web step and a test payment; document the exact manual verification step and test account used.
- Confirm staging/production test-data policy before any live smoke test; do not seed or mutate production data.

## Definition of done

- All Phase 0 endpoints exist, are protected/validated, and have passing Pest coverage; full Laravel suite passes.
- `android-app/learnvow-flutter/` builds, `flutter analyze` reports zero issues, and all Flutter unit/widget tests pass.
- App implements every screen group and locked rule above, with EN/BN strings, Quiet Daylight light/dark, integer-poisha formatting, device header, reader session, offline EPUB queue, audiobook service, flavor gating, and account deletion.
- Built artifact paths, install commands, signing/App Links/FCM/AdMob manual steps, and any deviations from `docs/13-flutter-app-plan.md` are reported with actual verification results.
