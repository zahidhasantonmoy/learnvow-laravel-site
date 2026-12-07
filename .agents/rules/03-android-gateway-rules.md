---
trigger: glob
globs: android-app/sms-payment-gateway-android/**
description: Build environment, universal OEM SMS reliability, BroadcastReceiver goAsync safety, and carrier anti-block rules for the LearnVow Android SMS & MFS Gateway app.
---

# LearnVow Android Gateway App Rules

## 1. Build & Test Environment
- **Mandatory JDK 21:** Always set `$env:JAVA_HOME = "C:\Users\zahid\.jdks\ms-21.0.6"` before running `.\gradlew.bat` (the system JDK 24 and Android Studio JBR 25 are incompatible with Gradle 8.9 / AGP 8.7.3).
- **SDK Targets:** Keep `compileSdk = 34`, `targetSdk = 34`, `minSdk = 24`.
- **Pre-release verification:** Always run `.\gradlew.bat testDebugUnitTest assembleDebug --no-daemon` and bump `versionCode` + `versionName` in `app/build.gradle.kts` before building a new APK.
- **Wireless ADB install:** Always install with `adb -s <ip:port> install --user 0 -r -g <apk>` so multi-user OEM devices (e.g., Samsung Secure Folder user 10) never fail and runtime permissions are cleanly granted.
- **Git exclusions:** Never commit `local.properties`, `.gradle/`, `build/`, `app/build/`, or `*.apk`.

## 2. Universal Android OEM & Carrier Reliability
- **Device-agnostic UX:** Target ANY Android 7–15 phone (Samsung, Oppo, Xiaomi/Redmi, Vivo, Realme, Huawei, Pixel) — never label screens or hardcode intents exclusively for one brand. Keep the multi-vendor auto-start fallback chain ending in `ACTION_APPLICATION_DETAILS_SETTINGS`.
- **CRITICAL `BroadcastReceiver.goAsync()` rule:** In `SmsSentReceiver.onReceive()`, ALWAYS read `val resultCode = this.resultCode` **BEFORE** calling `val pendingResult = goAsync()`. Calling `goAsync()` detaches `mPendingResult` and causes `this.resultCode` to always return `0` (`RESULT_CANCELED`), falsely marking sent SMS as `FAILED`.
- **Explicit `PendingIntent`:** Always build `sentIntent` using an explicit component (`Intent(context, SmsSentReceiver::class.java)`) so Android 12–15 reliably delivers the true `resultCode` and `errorCode`.
- **Bangladesh local dialing format:** On `bd` SIMs, normalize `+8801XXXXXXXXX` → `01XXXXXXXXX` before `SmsManager.sendTextMessage()` to prevent carrier/Teletalk `SYSTEM_ERR`.

## 3. Security & Carrier Anti-Block Protection
- **HMAC-SHA256 contract:** Sign `"$timestamp.$rawBody"` (lowercase hex), where `rawBody` is `""` for `GET`/`HEAD` requests — must match Laravel `VerifyGatewaySignature` byte-for-byte. Store `gatewaySecret` only in `EncryptedSharedPreferences`.
- **OTP vs Broadcast separation:** Always send `?include_broadcast=1|0` when polling `/api/v1/gateway/sms/pending`. Apply fast pacing (`4–8s`) for OTP/individual (`priority >= 5`) and slow anti-block pacing (`15–35s`, 2-min break per 20 broadcasts, daily broadcast cap, and OTP balance reserve) for bulk broadcasts (`priority == 1`).
