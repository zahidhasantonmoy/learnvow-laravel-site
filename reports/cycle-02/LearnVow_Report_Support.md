# LearnVow Test Cycle-02 — Support Role Report

> **Role:** `support` | **Panel:** `/admin` (Support group only) | **Live Account:** `support@learnvow.test`  
> **Live Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) | **Local Branch:** `fix/qa-2026-12-28 @ bce8281`  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (1 **P0** fatal HTTP 500 on ticket reply + 3 **P1** bugs: `'in_progress'` rejected, internal escalation leak to Reader, zero notifications + bulk SMS over-privilege)

---

## 1. Executive Summary

- **Live RBAC Boundary:** **100% PASS on forbidden routes** — Support got `200` on exactly the 8 authorized Support screens and **`403` on ALL 29 forbidden Operations/Finance/CMS/Governance/Author/Print-Partner routes** (`live-rbac-matrix.csv`).
- **RBAC Policy Concern:** Support **DOES** have live `200 OK` access to `/admin/sms-broadcast` (which searches all user phones/emails and sends bulk SMS/Email broadcasts!). Recommend restricting bulk broadcasts to `admin`/`super-admin` only.
- **Golden Path Step 11 BLOCKED/FAIL:** Replying on `/admin/support-tickets/{id}` throws a fatal HTTP `500` (`ViewSupportTicket.php:61`), `'in_progress'` throws `ValidationException`, escalation leaks internal staff notes directly into Reader-visible messages, and **zero notifications** are sent on reply, escalation, or resolution.

---

## 2. Role Coverage Table

| Route / Screen | Role Allowed | Test ID | Result | Evidence |
|---|---|---|---|---|
| `/admin` (Support Dashboard) | Support, Admin, SA | `B1-SUPPORT-001` | PASS | Live `200`; Support-only sidebar |
| `/admin/support-tickets`, `/create` | Support, Admin, SA | `B1-SUPPORT-002` | PASS | Live `200`, `ticket_links=9` |
| `/admin/support-tickets/{id}` (`ViewSupportTicket`) | Support, Admin, SA | `B0-SUPPORT-001`, `B7-SUPPORT-002` | **FAIL (P0)** | `replySupportTicket()` does not exist (`c2-bug-proofs.json`) |
| `/admin/escalations` (+ alias `/admin/support-escalations`) | Support, Admin, SA | `B0-SUPPORT-003`, `B7-SUPPORT-003` | **FAIL (P1)** | Internal escalation reason leaked into Reader-visible `support_messages` |
| `/admin/reports` | Support, Admin, SA | `B1-SUPPORT-005`, `B7-SUPPORT-006` | PASS (warn) | Live `200`; Direct Hide header properly restricted to Admin/SA; `ReportWebController:30` Review SQL bug |
| `/admin/reviews` | Support, Admin, SA | `B1-SUPPORT-006` | PASS | Live `200` |
| `/admin/faqs`, `/create`, `/{id}/edit` (+ alias) | Support, Admin, SA | `B0-SUPPORT-002`, `B7-SUPPORT-005` | PASS | Live `200`; dynamic EN/BN `/help` verified |
| `/admin/sms-broadcast` | Support (!), Admin, SA | `B1-SUPPORT-008`, `B9-SEC-009` | **WARN (P1)** | Live `200` — over-privileged access to all-user PII search & bulk SMS/Email |
| `/admin/profile` | Support, Admin, SA | `B1-SUPPORT-009` | PASS | Live `200` |
| All 29 Forbidden Routes | Blocked | `B1-SUPPORT-010` | **PASS** | 29/29 returned **`403`** (`live-rbac-matrix.csv`) |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-SUP-001` | `ViewSupportTicket` Reply action crashes HTTP `500` (`SUP-BUG-1`) | **P0** | Support, Admin, Reader | GP Step 11 | Any support ticket exists | Open `/admin/support-tickets/{id}` → click `Reply to Ticket` → submit | Reply saved & toast shown | Fatal `Error: Call to undefined method AdminOperationsService::replySupportTicket()` (`500`) | `c2-bug-proofs.json` `P0_SUP_BUG_1_METHOD_EXISTS` + `support-preprod-qa-report.md` | `laravel/app/Filament/Resources/SupportTicketResource/Pages/ViewSupportTicket.php:61-68` | Call `replyToSupportTicket(ticket:, actor: auth()->user(), ...)` |
| `C2-SUP-002` | `Next Status = in_progress` crashes with `ValidationException: Invalid ticket status.` (`SUP-BUG-3`) | P1 | Support, Admin | GP Step 11 | Reply modal open | Select `In Progress` in `Next Status` dropdown & submit | Ticket status updates to `in_progress` | Throws `Invalid ticket status.` | `c2-bug-proofs.json` `P1_SUPPORT_INPROGRESS_AND_LEAK` | `laravel/app/Services/AdminOperationsService.php:450` (omits `'in_progress'`) | Add `'in_progress'` to allowed statuses in `AdminOperationsService.php:450`, `SupportTicketResource::form()`, and `support/index.blade.php` |
| `C2-SUP-003` | Internal escalation note leaked directly to Reader in `support_messages` | P1 | Support, Admin, Reader | Pair 11 / GP Step 11 | Support escalates ticket with internal note | Inspect Reader's `/support` & `/api/v1/support/tickets/{id}` | Internal staff notes hidden from Reader (`is_internal = true`) | Reader sees `"[Escalated to Admin] INTERNAL SECRET: suspect fraud"` | `c2-bug-proofs.json` `P1_SUPPORT_INPROGRESS_AND_LEAK` | `laravel/app/Services/AdminOperationsService.php:535-540` | Add `is_internal` boolean column to `support_messages`; filter `where('is_internal', false)` for Reader web/API queries |
| `C2-SUP-004` | Zero notifications dispatched on Support reply, escalation, or resolution | P1 | Support, Admin, Reader | GP Step 11 / B6 Comms | Support replies or escalates ticket | Check Reader & Admin `/notifications` + mail | Reader notified on reply/resolution; Admin notified on escalation | Zero `LearnVowNotification` or mail calls exist | `AdminOperationsService.php:432-565` | `laravel/app/Services/AdminOperationsService.php:432-565` | Dispatch `LearnVowNotification` to Reader on reply/resolution and to assigned Admin(s) on escalation |
| `C2-SUP-005` | Support role granted full access to `/admin/sms-broadcast` (all-user phone/email search & bulk send) | P1 | Support, Super Admin | Pair 21 / B9 Security | Log in as `support@learnvow.test` | `GET /admin/sms-broadcast` | Bulk marketing/SIM broadcasts restricted to `admin`/`super-admin` | Live `200 OK` — exposes live SIM balance & all users' phone/email | `live-rbac-matrix.csv` row `Support,/admin/sms-broadcast` | `laravel/app/Filament/Pages/SmsBroadcastPage.php:77-81` | Change `hasAnyRole(['super-admin','admin','support'])` → `['super-admin','admin']` |
| `C2-SUP-006` | Closed tickets silently reopen to `open` via direct POST/API reply | P2 | Reader, Support | B7 Support | Ticket status is `closed` | `POST /support/{ticket}/reply` or `/api/v1/support/tickets/{id}/reply` | Rejected (`422`: closed ticket — open new ticket) | `SupportService::addReaderReply()` updates status back to `open` | `SupportService.php:77-110` | `laravel/app/Services/SupportService.php:77-110` | Reject replies when `$ticket->status === 'closed'` |
| `C2-SUP-007` | Polymorphic `GET /reports` SQL crash risk for Review reports & unpublished `book_id` allowed on web | P2 | Reader, Support | B7 Support | Reader reports a `Review` | `GET /reports` | Lists report safely | `with('reportable:id,title,title_en,slug')` queries nonexistent `title_en`/`slug` on `reviews` table | `ReportWebController.php:30,68` | `laravel/app/Http/Controllers/ReportWebController.php:30,68` | Use `morphWith` per type; enforce `->published()` on web `POST /reports` |
| `C2-SUP-008` | Public `/contact` form not persisted into Support Ticket inbox | P2 | Guest, Support | Pair 6 | Guest submits `/contact` | Check `/admin/support-tickets` | Inquiry tracked in ticket inbox (even if SMTP fails) | Only `Mail::raw()` sent; lost if `MAIL_MAILER=log` or SMTP fails | `LegalAndSeoController.php:121-127` | `laravel/app/Http/Controllers/LegalAndSeoController.php:121-127` | Optionally create a `SupportTicket` row (with `source='contact_form'`) alongside mail |
| `C2-SUP-009` | `SUP-BUG-2`: Switch Account labels Support as `(Reader)` + hardcoded English flashes | P3 | Support | B0 Regression / B8 i18n | Support visits `/print-partner/login` | Inspect role label & `/support` flash messages | Shows `(Support)` & localized BN flash messages | Shows `(Reader)`; `SupportWebController:53,145` flash hardcoded EN | `qa-reports/2026-12-28/support-preprod-qa-report.md` | `RedirectWrongRoleOnPartnerLogin.php`, `SupportWebController.php:53,145` | Render actual role badge; move flash messages to `lang/{en,bn}/support.php` |
| `C2-SUP-010` | `SmsBroadcastPage::getViewData()` runs full-table user cursor on every Livewire keypress | P3 | Support, Admin | B10 Perf | Open `/admin/sms-broadcast` | Type in message/search box | Debounced / cached count only | Re-queries all users on every render | `SmsBroadcastPage.php:290-293` | `laravel/app/Filament/Pages/SmsBroadcastPage.php:290-293` | Use `COUNT(*)` query instead of hydrating cursor on render |
