# LearnVow — Android app

The Flutter client for LearnVow (শেখার অঙ্গীকার). It talks to the same Laravel service as the
website, over `/api/v1`, and its reader is a WebView onto the server's own reader at
`/reader/{slug}?embed=1` — so a fix to the web reader reaches the app without a release.

Target audience: cheap Android phones on metered data. Download size and frame cost are
product requirements here, not polish.

## Build

```powershell
# Debug on a device or emulator (includes x86_64, so emulators work)
./tool/build_android.ps1 -Flavor direct -Mode debug

# Sideload release: one APK per ABI, obfuscated
./tool/build_android.ps1 -Flavor direct -Mode release

# Play Store
./tool/build_android.ps1 -Flavor play -Mode appbundle
```

Flavors are `direct` (sideload; in-app payment enabled) and `play` (Play Store; in-app
payment disabled for policy). Each reads its `--dart-define` values from `config/<flavor>.json`.

### Why release APKs are split per ABI

A fat APK carries native libraries for every architecture at once. On this app that was
55 MB of a 59 MB download, and a phone can only ever run one of them:

| Artifact | Size |
| --- | --- |
| fat APK (all ABIs) | 58.9 MB |
| `app-armeabi-v7a-direct-release.apk` | 18.5 MB |
| `app-arm64-v8a-direct-release.apk` | 21.1 MB |

Release APKs cover the two ABIs real phones use. `x86_64` is for emulators and a few
Chromebooks, so it is left out of sideload APKs — use `-Mode debug` on an emulator — and kept
in the app bundle, where Play ships each device only its own slice at no cost to any reader.

Pass `-FatApk` only when one file genuinely has to run anywhere, such as a hardware-test
handout.

### Debug symbols

Release and appbundle builds are obfuscated, with symbols written to `build/symbols/<flavor>`.
**Keep the symbol files for every build you ship.** Without them a crash report from that
build cannot be mapped back to source lines.

## Assets

`assets/fonts/` and `assets/reader/` are checked-in binaries and vendored libraries. Both have
been broken before by a download that returned an HTML error page with a 200 status and got
committed with the right file extension — once for `epub.min.js`, which silently disabled
offline reading, and once for all four Inter weights, which silently dropped the UI font.
Neither failed a build.

- `tool/fonts/README.md` — where each font comes from, and `tool/fonts/subset_fonts.sh` to
  rebuild the subset faces.
- `test/font_assets_test.dart` — fails if a declared font is not a font.
- `test/reader_assets_test.dart` — fails if a bundled reader library is a placeholder.
- The build script re-checks the fonts *inside* the finished APK, because an asset-merge task
  can report UP-TO-DATE against a stale snapshot and package the previous bytes.

## Checks

```bash
flutter analyze
flutter test
```

`test/render_cost_test.dart` guards the two render costs that decide whether the app stays
smooth on a low-end phone — cover images decoding at their painted size, and book grids
staying virtualised. Neither is visible in a screenshot.

## Before a store release

Two files are deliberately not in the repository and must be supplied:

- `android/key.properties` — the upload keystore. Without it the release build falls back to
  debug signing, which compiles but is not distributable.
- `android/app/google-services.json` — Firebase, for push notifications.
