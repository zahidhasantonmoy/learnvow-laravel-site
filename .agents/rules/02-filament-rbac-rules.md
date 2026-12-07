---
trigger: glob
globs: laravel/app/Filament/**,laravel/resources/views/filament/**
description: Strict RBAC boundaries, Filament table/column patterns, and N+1 prevention for LearnVow Admin, Super Admin, Support, and Print Partner panels.
---

# LearnVow Filament & RBAC Rules

## 1. Strict 7-Role Panel Boundaries
Never blur role privileges — enforce them with Policies, Gates, and `canAccess()`/`authorize()`, NEVER UI-hiding alone:
- **Super Admin (`super-admin`, `settings.manage` / `pricing.manage`):** Exclusive owner of `/admin/settings`, `/admin/roles`, `/admin/users`, `/admin/devices`, `/admin/audit-logs`, `/admin/backups`, `/admin/maintenance`, `/admin/protection`, `/admin/pool`, `/admin/sms-gateway`, author `revenue_share_pct` overrides, and payout approvals/mark-paid. Exactly ONE `super-admin` account may ever exist.
- **Admin (`admin`):** Can verify manual TrxID payments, approve/reject books & authors, manage orders/print queue/coupons/refunds (within configured window)/CMS/banners, send SMS/Email broadcasts (`/admin/sms-broadcast`), and use `Direct Hide / Unhide Book` on `/admin/reports`. CANNOT edit settings, book prices, author share %, roles, users, or approve payouts.
- **Support (`support`):** Can manage `/admin/support-tickets`, `/admin/escalations`, `/admin/reviews`, `/admin/faqs`, and review/escalate `/admin/reports`. MUST NOT see or invoke `Direct Hide / Unhide Book`, `/admin/books`, `/admin/payments`, `/admin/orders`, or `/admin/settings`.
- **Print Partner (`print-partner`):** Uses `/print-partner` panel strictly scoped by `assigned_partner_id = auth()->id()`. Every navigation label, heading, KPI, column, and profile label MUST use `__('print_partner.*')` so EN & BN both work completely.

## 2. Filament Column & Action Pitfalls (Production-Verified)
- **Computed / Nullable / Array Columns:** NEVER rely on `->formatStateUsing()` when the underlying attribute can be `null` (Filament skips `formatStateUsing` on `null`!) or an `array` (Filament invokes `formatStateUsing` once per array item, causing duplicate text!). Always use `->getStateUsing(fn (Model $record): string => ...)` instead (see `AuditLogResource` and `DeviceResource`).
- **Always pair `->visible()` with `->authorize()`:** Every sensitive header/record `Action` must enforce server-side authorization via `->authorize(...)` in addition to `->visible(...)`.
- **Prevent N+1 Queries:** On tables referencing relationships or polymorphic targets (e.g. `ReportResource` accessing `$record->reportable`), always add `->modifyQueryUsing(fn (Builder $query): Builder => $query->with(...))`.
- **Audit Logging:** Every state-changing Filament action (approvals, rejections, toggles, visibility changes, settings, payouts, broadcasts) MUST call `AdminOperationsService::recordAudit()` with `before`, `after`, `ip`, and `userAgent`.
- **Custom Filament Blade Pages:** Filament's prebuilt CSS may not scan new Tailwind utilities in custom Blade views (`resources/views/filament/pages/*.blade.php`). Include a compact scoped `<style>` block (`.lv-*` prefix, supporting `.dark`) for custom page layouts and tables so cards and badges always render cleanly.
