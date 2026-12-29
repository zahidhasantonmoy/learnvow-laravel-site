# LearnVow Cycle-02 — Fix Prompt Pack: PRINT PARTNER

```text
Fix every Cycle-02 Print Partner defect below (write Pest tests verifying exact integer poisha & status invariants):

1. [P1 — C2-PP-001] COD Delivered Print Order Never Settles Order/Payment or Credits Author Royalty
   - Repro: Create COD `bd_pod` order -> assign partner -> printing -> ready -> shipped -> delivered. `orders.status` stays `cod_confirmed` and 0 `author_earnings` rows exist.
   - Root cause: laravel/app/Services/AdminOperationsService.php:652-715 updates `PrintOrder.status` to `delivered` without settling the parent `Order`/`Payment` or calling `BillingService::recordSaleAuthorEarnings()`.
   - Fix: Inside a DB transaction when `$status === 'delivered'` and `$printOrder->payment_method === 'cod'`, mark the COD `Payment` verified (if still pending), set `Order.status = 'paid'`, `paid_at = now()`, call `BillingService::recordSaleAuthorEarnings($order)`, and write `audit_logs`. Guard against double-crediting.

2. [P1 — C2-PP-002] Print Partner Cannot See COD Collection Amount (`total_poisha`)
   - Root cause: laravel/resources/views/filament/print-partner/view-order.blade.php:60-69 displays `partner_cost_poisha` and `COD` label but omits `total_poisha`.
   - Fix: When `$record->payment_method === 'cod'`, display `$record->total_poisha` prominently as "COD Amount to Collect / ক্যাশ অন ডেলিভারি সংগ্রহযোগ্য" (do NOT expose author_share or platform_share).

3. [P1 — C2-PP-003] Bengali City Name `"ঢাকা"` Overcharged `৳110` Instead of `৳60`
   - Root cause: laravel/app/Services/PrintService.php:65 uses `stripos(trim($city), 'dhaka') !== false` only.
   - Fix: Match both English and Bengali Dhaka (`stripos($c, 'dhaka') !== false || str_contains($c, 'ঢাকা')`).

4. [P2 — C2-PP-004] Blank `courier` & `tracking_number` Allowed on `shipped`
   - Root cause: AdminOperationsService.php:652-701, ViewAssignedPrintOrder.php:72-77, AssignedPrintOrderResource.php:176-184.
   - Fix: Require non-empty `courier` and `tracking_number` whenever transitioning to `'shipped'`.

5. [P2 — C2-PP-005] `PartnerProfilePage` Missing `bd_pod` Filter & Phone Uniqueness Check
   - Root cause: laravel/app/Filament/PrintPartner/Pages/PartnerProfilePage.php:73-104.
   - Fix: Scope KPI queries with `->where('type', 'bd_pod')`, normalize phone via `PhoneNormalizer`, and validate `Rule::unique('users', 'phone')->ignore($user->id)` cleanly so duplicate phone never throws SQL 500.

6. [P3 — C2-PP-006] Deploy `PP-BUG-1/2/3` (`2440a0e`), Fix Switch Account Role Label, Add Packing Slip
   - Fix: Merge & deploy `fix/qa-2026-12-28` (`2440a0e`, `bce8281`) to live, show real role on Switch Account (`SUP-BUG-2`), and add a printable packing slip / delivery label view on `ViewAssignedPrintOrder`.

7. [P3 — C2-PP-007] Optional 2FA on Print Partner Panel
   - Fix: Configure `AppAuthentication::make()->recoverable()` on `laravel/app/Providers/Filament/PrintPartnerPanelProvider.php` and clean up internal margin fields from Reader `GET /api/v1/print-orders` (`PrintController.php:22`).
```
