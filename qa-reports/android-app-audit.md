# Android app audit — Guest, Reader, Author

**Date:** 2026-12-24
**Scope:** `android-app/learnvow-flutter/` audited against the Laravel web app and
`docs/13-flutter-app-plan.md`. Roles covered: `guest`, `reader`, `author`.
Fixes applied to the **Android app only** — no web or Laravel code was changed.

## Method

- Route map diff: 109 web GET routes vs 48 Flutter routes.
- API surface diff: 122 `/api/v1/*` endpoints vs the 86 the app actually calls.
- Dead-code sweep: repository methods never referenced by any screen.
- Unrouted screens, `TODO`/`FIXME`/`UnimplementedError` sweep.
- EN/BN translation parity across `app_en.arb` / `app_bn.arb`.
- Guest-path review of book detail, library, search and reader.

## Verified correct — no change needed

- **EN/BN parity is exact**: 229 keys each, nothing missing in either direction.
- **No unrouted screens, no TODO/FIXME**. The three `UnimplementedError`s are
  standard Riverpod provider overrides, not gaps.
- **Guest dead ends: none.** Every gated action on book detail already pushes
  `/login?redirect=<return path>`, so a guest returns to the book after signing in.
  Entitlement comes from the server `cta` object, never computed client-side.
- **Categories are covered** despite having no dedicated route: Home renders
  category chips into `/search?category=<slug>`, and Search carries the filter
  pills. The spec's "Categories" screen is satisfied by Browse/Search.
- **Author Lite's reduced scope is intentional**, not a defect. Uploads, cover
  art, promotions, review replies and tax/KYC stay in the web Author Studio by
  design (`docs/13-flutter-app-plan.md` Phase 8), so the 11 web `author/*`
  screens with no mobile equivalent are correct as-is.

## Findings and fixes

| # | Role | Severity | Finding | Fix |
|---|---|---|---|---|
| 1 | Author | High | **Reading shares were unreachable.** `AccountRepository.authorReadingShares()` was fully written and `GET /author/reading-shares` worked, but no screen and no route ever called it — the method was dead code. Author Lite explicitly lists "monthly reading shares / সাবস্ক্রিপশন পুল শেয়ার" as in scope, so a spec'd feature was invisible. | New `AuthorReadingSharesScreen` + `/author/reading-shares` route + dashboard entry. |
| 2 | Author | Medium | **Payout statements could not be obtained.** `GET /author/payouts/{id}/statement` existed; the app never called it. Payout rows also showed only a status and an amount, with no date. | `shareAuthorPayoutStatement()` reusing the existing invoice download-and-share pattern; payout rows now show the request date and a statement button. |
| 3 | Reader | Medium | **Follow was a one-way door.** A reader could follow an author from the profile, but `GET /me/following` was never called, so there was no way to see or undo follows anywhere in the app. | New `FollowingScreen` + `/following` route + Account entry, with unfollow and an empty state. |
| 4 | Reader | Low | **`GET /for-you` was never called.** The server computes personalised recommendations; Home showed only generic rails (free / premium / newest / popular). | "For you" / "আপনার জন্য" rail on Home, fetched only when signed in and wrapped so a failure can never empty the catalog. |

### Detail on #1

The subscription pool is the money-sensitive one. The screen renders only
server-computed values — estimated earning, share percent, qualifying minutes,
author pool and net subscription revenue — all in integer poisha through
`moneyText()`. Nothing is recalculated on the device. It carries a month
selector (`?month=YYYY-MM`, capped at the current month) and states the rule
plainly in both languages: a read counts at ≥10 minutes or ≥10% of the book,
80% of subscription revenue after fees, shared by reading time, paid monthly.

## Deliberately not changed

- **Guest EPUB download.** `GET /books/{slug}/download-free` is public on the web
  for free and public-domain books, but in the app `_download()` sends a guest to
  login. The offline library is a per-user local database, so downloading without
  an account has nowhere to live. Left as-is — changing it means changing the
  offline storage model, which is an owner decision.
- `/quote-cards/{id}`, `/clubs/{id}/posts/{id}/moderate`, and the
  `author/books/*` upload, promotion and review-reply endpoints: out of scope for
  guest/reader/Author Lite.
- `ReaderRepository.showProgress()` is unused. Harmless; flagged, not removed.

## Verification

- `flutter analyze` — **no issues found**.
- `flutter test` — **30 passed** (26 before, 4 added for the new paths: pool
  payload field contract, zero-share author, following payload with both pen
  names, and a follow row whose author is missing).
- Not yet verified on hardware. The phone (CPH2365, Android 13) is connected and
  the build is current, but the app has never been installed on it — the
  real-device smoke test in the plan's Definition of Done remains open.

---

# Production readiness & security review

**Date:** 2026-12-24

## Security findings

| # | Severity | Finding | Status |
|---|---|---|---|
| S1 | **High** | **`allowBackup` was unset, so it defaulted to `true`.** Android's auto-backup and `adb backup` could copy app-private storage off the device — that storage holds downloaded EPUBs, watermarked copies, the SQLite entitlement/offline metadata and reading data. A restored backup would carry one buyer's licensed books onto another device, defeating the 3-device limit and the social-DRM watermark. | **Fixed**: `allowBackup="false"`, `fullBackupContent="false"`, plus `data_extraction_rules.xml` excluding every domain from both cloud backup and device-to-device transfer. Verified in the built APK with `aapt2`. |
| S2 | Medium | Plugins required NDK 27.0.12077973; the build used `flutter.ndkVersion` (26.3) and warned on every release build. Native-code mismatch against what the plugins were compiled for. | **Fixed**: NDK 27.0.12077973 installed and pinned in `build.gradle.kts`. Release build is now warning-free. |
| S3 | **Blocker** | **Release APKs are signed with the Android Debug certificate** (`CN=Android Debug`), because no `android/key.properties` or keystore exists. Not distributable on Play or as a trusted direct download. | **Owner action** — see below. |
| S4 | Medium | `https://vynixcore.top/.well-known/assetlinks.json` returns **404**, and the local copy still carries `REPLACE_WITH_RELEASE_CERT_SHA256_FINGERPRINT`. App Links for `/books/`, `/bn/books/`, `/gifts/redeem` and `/reset-password/` will not auto-verify, so those links open in the browser instead of the app. | **Blocked by S3** (needs the real release fingerprint), then deploy. |

### Verified correct — no change needed

- **Token storage** uses `flutter_secure_storage` (Android Keystore), not shared preferences.
- **No sensitive logging.** The only network log is `debugPrint('API <method> <path>')`, wrapped in `kDebugMode` and carrying paths only — never headers, tokens or payment payloads.
- **Cleartext traffic is off** in release (`usesCleartextTraffic="false"` plus a network security config whose only exception is loopback for the offline reader). The debug override is a separate `src/debug` manifest and cannot reach release.
- **Screenshot blocking is correctly scoped**: `_secure = !isDrmFree` where `isDrmFree => isFree || isPublicDomain`, so paid books get `FLAG_SECURE` and public-domain books stay DRM-free, matching the locked rule.
- **The offline reader's loopback server is hardened**: `Random.secure()` URL token, token-prefixed path check, `..` and backslash traversal rejected, allowlisted assets only.
- **Release build is minified and resource-shrunk** (R8 + ProGuard rules), `multiDex` on, core library desugaring on, `targetSdk` 35.
- **No `debuggable` flag** in the release manifest.
- **Permissions are minimal**: INTERNET, ACCESS_NETWORK_STATE, POST_NOTIFICATIONS, FOREGROUND_SERVICE(+MEDIA_PLAYBACK), WAKE_LOCK. No storage permissions — all content lives in app-private storage.

## UX fix

- **Gift history had an unrecoverable error state.** On failure it rendered a red line of text with no retry, so a reader on a flaky Bangladeshi connection had to leave and re-enter the screen. Now shows a Retry button. Every other `FutureBuilder` in the app was checked and already has an `AppErrorView` with retry.

## Web API changes

**None were needed.** Every endpoint the four new/fixed app features use already
existed server-side (`/author/reading-shares`, `/author/payouts/{id}/statement`,
`/me/following`, `/for-you`). The gap was entirely on the app side — the API was
ahead of the client.

## Build verification

| Artifact | Size | Result |
|---|---|---|
| `app-direct-release.apk` | 58 MB | Built clean |
| `app-play-release.apk` | 58 MB | Built clean |
| `app-play-release.aab` | 47 MB | Built clean |

- `flutter analyze` — no issues.
- `flutter test` — 30 passed.

## Remaining blockers to a real production release — owner actions

These cannot be done for you, and I have deliberately not done them:

1. **Create the upload/release keystore.** This is the app's permanent identity:
   whoever holds it controls all future updates, and if it is lost the app can
   never be updated on Play again. Generate it yourself, back it up offline, and
   write `android/key.properties` (already gitignored).
   `keytool -genkey -v -keystore learnvow-upload.jks -keyalg RSA -keysize 4096 -validity 10000 -alias upload`
2. **Publish `assetlinks.json`** with that keystore's SHA-256 fingerprint
   (`keytool -list -v -keystore learnvow-upload.jks -alias upload`) and confirm
   `https://vynixcore.top/.well-known/assetlinks.json` returns 200.
3. **Firebase `google-services.json`** if push notifications are wanted; without
   it push stays disabled by design while the notification inbox still works.
4. **AdMob unit IDs** to replace the labelled placeholder slots.
5. **Real-device smoke test** — still not run on hardware.
