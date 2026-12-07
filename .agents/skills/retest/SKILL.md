---
name: retest
description: >-
  Re-verify all FIXED-PENDING-RETEST issues from qa-reports/YYYY-MM-DD/ live on production or
  staging (1280x800 & 375x812, EN & BN, bfcache, RBAC, console), marking each FIXED-VERIFIED or REOPENED.
---

# `/retest` — Live Re-Verification of Fixed QA Issues

Invoke as `/retest` (verifies all `FIXED-PENDING-RETEST` issues in the latest `qa-reports/YYYY-MM-DD/` folder) or `/retest <Issue-ID...>` (e.g. `/retest Author-01 Support-01`).

## Step 1 — Load Targets & Confirm Deploy State
1. Scan the latest `qa-reports/YYYY-MM-DD/` folder (`00-FINAL-SUMMARY.md` and `01-*.md` … `07-*.md`) for every item marked **`FIXED-PENDING-RETEST`** (or the explicitly requested IDs).
2. Check if the fix commit has already been deployed to `https://vynixcore.top/` (if not yet deployed, stop and recommend running `/cpanel-deploy` first so you don't retest stale production code!).

## Step 2 — Re-Execute Exact Repro Steps Live
Group issues by role and use an **isolated browser context per role** (plus `curl.exe` for API/header checks):
- **Layout / Overflow fixes:** Measure `document.documentElement.scrollWidth <= window.innerWidth` at BOTH `1280×800` and `375×812` in both `EN` and `BN`.
- **Security / `bfcache` fixes:** Log in → open private page → `Log out` → press browser **Back** → confirm redirect to `/login` AND check `Cache-Control: no-store` response header.
- **RBAC fixes:** Log in as the restricted role and probe the exact blocked route/action (`403`/`404` or button absent).
- **API fixes:** Test with `curl.exe` both with and without `Accept: application/json` (`401` JSON).
- **Console / Reader fixes:** Open `/reader/{slug}` and confirm `0` console errors (`Permissions policy violation: unload` gone) + dictionary search works.
- **Filament / Localization fixes:** Verify exact column output (`AuditLog` single diff, `Device` green `Active` badge, `Print Partner` BN labels, etc.).
- Capture fresh proof screenshot(s) in `qa-reports/YYYY-MM-DD/screenshots/retest-<id>.png` for any visual fix or reopened bug.

## Step 3 — Mark Statuses & Refresh Summary
1. Update each retested issue row in its role report AND in `00-FINAL-SUMMARY.md`:
   - Confirmed fixed → **`FIXED-VERIFIED ✅ (YYYY-MM-DD)`** + brief verification note.
   - Still reproducing → **`REOPENED ❌ (YYYY-MM-DD)`** + exact new observation, screenshot path, and suspected cause.
2. Recalculate the scorecard counts in `00-FINAL-SUMMARY.md` (`OPEN`, `FIXED-PENDING-RETEST`, `FIXED-VERIFIED`, `REOPENED`).

## Step 4 — Concise Bangla Retest Summary
Report:
- Total retested, **`FIXED-VERIFIED ✅`** count, **`REOPENED ❌`** count, and remaining `OPEN` P0/P1 count.
- Clickable links to updated reports and any new `REOPENED` items (suggesting `/fix-phase` if any reopened, or declaring **Release Verified ✓** when 0 P0/P1 remain).
