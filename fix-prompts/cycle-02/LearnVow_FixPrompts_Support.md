# LearnVow Cycle-02 — Fix Prompt Pack: SUPPORT

```text
Fix every Cycle-02 Support defect below (write Pest regression tests for each):

1. [P0 — C2-SUP-001 / SUP-BUG-1] Fatal HTTP 500 on ViewSupportTicket Reply
   - Repro: Open `/admin/support-tickets/{id}` -> click `Reply to Ticket` -> submit.
   - Root cause: laravel/app/Filament/Resources/SupportTicketResource/Pages/ViewSupportTicket.php:61-68 calls non-existent `AdminOperationsService::replySupportTicket(responder: ...)`.
   - Fix: Change to `replyToSupportTicket(ticket: $ticket, actor: auth()->user(), body: (string) $data['body'], status: (string) $data['status'], ip: request()->ip(), userAgent: request()->userAgent())`.

2. [P1 — C2-SUP-002 / SUP-BUG-3] `Next Status = in_progress` Throws `Invalid ticket status.`
   - Root cause: laravel/app/Services/AdminOperationsService.php:450 omits `'in_progress'`.
   - Fix: Add `'in_progress'` to the allowed status whitelist in `AdminOperationsService.php:450`, `SupportTicketResource::form()` (L89-95), and `resources/views/support/index.blade.php` (L59-66) with EN/BN labels.

3. [P1 — C2-SUP-003] Internal Escalation Reason Leaked to Reader
   - Root cause: laravel/app/Services/AdminOperationsService.php:535-540 inserts `'[Escalated to Admin] ' . $cleanReason` into reader-visible `support_messages` with no `is_internal` flag.
   - Fix: Add migration adding `is_internal boolean default false` to `support_messages`, set `is_internal = true` on escalation/internal staff notes, and filter `->where('is_internal', false)` in Reader web & API ticket queries.

4. [P1 — C2-SUP-004] Zero Notifications on Reply, Escalation, or Resolution
   - Root cause: laravel/app/Services/AdminOperationsService.php:432-565 dispatches no notifications.
   - Fix: Dispatch `LearnVowNotification` to the ticket owner on reply/resolution and to active `admin` / assigned admin users on escalation.

5. [P1 — C2-SUP-005] Restrict `/admin/sms-broadcast` Away from Support Role
   - Root cause: laravel/app/Filament/Pages/SmsBroadcastPage.php:77-81 grants `support` full access to all-user phone/email search & bulk SMS/Email.
   - Fix: Restrict `canAccess()` to `hasAnyRole(['super-admin', 'admin'])`.

6. [P2 — C2-SUP-006] Closed Tickets Reopenable via Direct POST/API Reply
   - Root cause: laravel/app/Services/SupportService.php:77-110 never checks `$ticket->status === 'closed'`.
   - Fix: Reject replies on `closed` tickets with a localized ValidationException (422).

7. [P2 — C2-SUP-007] Polymorphic `GET /reports` SQL Crash Risk + Unpublished Book Report
   - Root cause: laravel/app/Http/Controllers/ReportWebController.php:30 uses `->with('reportable:id,title,title_en,slug')` (breaks on Review reports); line 68 omits `->published()`.
   - Fix: Use `morphWith([Book::class => fn($q) => $q->select('id','title','title_en','slug'), Review::class => fn($q) => $q->select('id','book_id','body')])` and require `->published()` on book reports.

8. [P2 — C2-SUP-008] Public `/contact` Form Not Saved to Support Inbox
   - Root cause: laravel/app/Http/Controllers/LegalAndSeoController.php:121-127 only calls `Mail::raw()`.
   - Fix: Create a `SupportTicket` record (`subject` prefixed `[Contact]`) alongside email delivery so inquiries never disappear if SMTP fails.

9. [P3 — C2-SUP-009 / SUP-BUG-2] Switch Account Role Label + Localized Flashes
   - Root cause: RedirectWrongRoleOnPartnerLogin.php / switch-account.blade.php shows `(Reader)` for Support; SupportWebController.php:53,145 flash hardcoded EN strings.
   - Fix: Display the user's actual localized role name and move flash messages to `lang/{en,bn}/support.php`.

10. [P3 — C2-SUP-010] `SmsBroadcastPage::getViewData()` Full-Table Cursor on Every Keypress
    - Root cause: laravel/app/Filament/Pages/SmsBroadcastPage.php:290-293.
    - Fix: Compute audience size via SQL `COUNT(*)` instead of hydrating all users on every Livewire render.
```
