# LearnVow Test Cycle-02 — Print Partner Role Report

> **Role:** `print-partner` | **Panel:** `/print-partner` (Filament) | **Live Account:** `print.partner@learnvow.test`  
> **Live Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) | **Local Branch:** `fix/qa-2026-12-28 @ bce8281`  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (COD delivered royalty bug + missing COD collection amount + Bengali Dhaka shipping bug)

---

## 1. Executive Summary

- **Live RBAC & Scoping:** **100% PASS** — `print.partner@learnvow.test` landed on `/print-partner/assigned-print-orders` (`200 OK`), and received **`403` on every `/admin/*` and `/author/*` URL** (`live-rbac-matrix.csv`).
- **Live Data Limitation:** Partner currently has `0` assigned and `0` delivered orders on live production, so the full `received → printing → ready → shipped → delivered` pipeline was verified via isolated in-memory SQLite proof (`c2-bug-proofs.json`) + `PrintPartnerQaCycleOneTest`.
- **Deployment Drift:** `PP-BUG-1/2/3` (topbar tooltip, EN title suffix, BN empty state, 403 BN year) are **FIXED on `fix/qa-2026-12-28` (`2440a0e`, `bce8281`)**, NOT yet deployed to live `0bd0324`.

---

## 2. Role Coverage Table

| Route / Screen | Role Allowed | Test ID | Result | Evidence |
|---|---|---|---|---|
| `/print-partner/login` | Guest (non-PP auth gets 403 switch) | `B0-PARTNER-002`, `B1-PARTNER-001` | WARN | Live `403` Switch Account preserves session; `SUP-BUG-2` mislabels Support as `(Reader)` |
| `/print-partner/assigned-print-orders` | Print Partner (own `bd_pod`) | `B1-PARTNER-002`, `B7-PRINT-003` | PASS | Live `200`; strict `assigned_partner_id` + `bd_pod` scoping |
| `/print-partner/assigned-print-orders/{id}` | Print Partner (own only) | `B1-PARTNER-003/004`, `B7-PRINT-004/005` | **FAIL (P1)** | Missing COD `total_poisha` amount; blank tracking allowed on `shipped`; COD delivery credits `৳0` author royalty |
| `/print-partner/history` | Print Partner (own `delivered`) | `B0-PARTNER-001`, `B1-PARTNER-005` | PASS | Live `200`; `PP-BUG-3` fixed on unmerged `2440a0e` |
| `/print-partner/profile` | Print Partner | `B0-PARTNER-001`, `B1-PARTNER-006` | **FAIL (P2)** | Live `200`; `save()` lacks `PhoneNormalizer` & unique check → duplicate phone SQL 500 |
| `/admin/*`, `/author/*` | Blocked | `B1-PARTNER-008` | **PASS** | All returned **`403`** in `live-rbac-matrix.csv` |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-PP-001` | COD `delivered` print order never settles `Order`/`Payment` or credits Author royalty | P1 | Print Partner, Admin, Author | GP Step 10 | Assigned COD `bd_pod` order exists | Partner transitions `received → printing → ready → shipped → delivered` | `Order` flips `cod_confirmed → paid`, `Payment` → `verified`, `AuthorEarning` created | `order.status` stays **`cod_confirmed`**, **`cod_earning_created: false` (`৳0` royalty!)** | `c2-bug-proofs.json` `P1_COD_DELIVERY_AND_DHAKA_BN` | `laravel/app/Services/AdminOperationsService.php:652-715` | On `delivered` for `payment_method='cod'`, mark COD payment verified & call `BillingService::recordSaleAuthorEarnings()` |
| `C2-PP-002` | Print Partner cannot see COD collection amount (`total_poisha`) on Order Detail | P1 | Print Partner, Reader | GP Step 9 / B7 Print | Assigned COD order | Open `/print-partner/assigned-print-orders/{id}` | Displays clear COD cash-to-collect (`total_poisha`) | Shows `partner_cost_poisha` and `COD` label only — omits `total_poisha` | `laravel/resources/views/filament/print-partner/view-order.blade.php:60-69` | `laravel/resources/views/filament/print-partner/view-order.blade.php:60-69` | Show `total_poisha` (labeled `Cash to Collect (COD)`) when `payment_method === 'cod'` (without revealing author/platform split) |
| `C2-PP-003` | Bengali city name `"ঢাকা"` overcharged `৳110` instead of `৳60` shipping | P1 | Reader, Print Partner | GP Step 8 / B7 Print | Checkout BD POD order | Enter `shipping_city = "ঢাকা"` | `6000` poisha (`৳60`) | **`11000` poisha (`৳110`)** (`Dhaka` = `6000`) | `c2-bug-proofs.json` `P1_COD_DELIVERY_AND_DHAKA_BN` | `laravel/app/Services/PrintService.php:65` | Check both `stripos($city, 'dhaka') !== false` AND `str_contains($city, 'ঢাকা')` |
| `C2-PP-004` | Blank `courier` and `tracking_number` allowed when marking order `shipped` | P2 | Print Partner, Reader | GP Step 9 | Assigned order in `printing`/`ready` | Submit `status='shipped'` with `tracking_number=''`, `courier=''` | Rejected — tracking/courier required for `shipped` | `shipped_with_blank_tracking: "ALLOWED"` | `c2-bug-proofs.json` + `ViewAssignedPrintOrder.php:72` | `AdminOperationsService.php:652-701`, `ViewAssignedPrintOrder.php:72-77`, `AssignedPrintOrderResource.php:176-184` | Require non-empty `courier` and `tracking_number` when `$status === 'shipped'` |
| `C2-PP-005` | `PartnerProfilePage` misses `type='bd_pod'` KPI filter & phone uniqueness check (SQL 500) | P2 | Print Partner | B1 Profile | Partner updates phone to existing user's phone | Save profile form | Clean validation error + `bd_pod`-only KPIs | Unhandled SQL unique violation 500; un-normalized phone | `PartnerProfilePage.php:73-104` | `laravel/app/Filament/PrintPartner/Pages/PartnerProfilePage.php:73-104` | Scope KPIs `where('type','bd_pod')`, normalize with `PhoneNormalizer`, validate `Rule::unique('users','phone')->ignore($user->id)` |
| `C2-PP-006` | `PP-BUG-1/2/3` live drift + `SUP-BUG-2` `(Reader)` label on Switch Account + missing packing slip | P3 | Print Partner, Support | B0 Regression / B8 UX | On live `0bd0324` | Open `/print-partner/history` & Switch Account as Support | Localized tooltips/title/empty-state, `(Support)` role label, printable packing slip | `2440a0e` unmerged on live; Switch Account mislabels non-partner roles; no packing slip / Print PDF download | `qa-reports/2026-12-28/print-partner-preprod-qa-report.md` | `RedirectWrongRoleOnPartnerLogin.php` / `switch-account.blade.php`, `PrintPartnerPanelProvider.php` | Merge/deploy `2440a0e`, display actual Spatie role name on Switch Account, add printable packing slip view |
| `C2-PP-007` | No 2FA available on Print Partner panel | P3 | Print Partner | B9 Security | Print Partner logs in | Check `/print-partner/profile` | Optional/configurable 2FA for external press accounts handling buyer addresses | Zero MFA configured | `PrintPartnerPanelProvider.php` | `laravel/app/Providers/Filament/PrintPartnerPanelProvider.php` | Enable `AppAuthentication` on `PrintPartnerPanelProvider` |
