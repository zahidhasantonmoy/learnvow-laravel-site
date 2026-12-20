# Support / Moderator UI/UX Verification & Fix Audit (`LV-072`–`LV-076`, `LV-110`–`LV-112`)

- **Date:** 2026-12-20
- **Environment:** Local QA server (`http://127.0.0.1:8000`, isolated SQLite DB `scratch/local_qa.sqlite`) — zero production access, zero real payments, payouts, SMS sends, or emails triggered.
- **Viewports Checked:** Desktop `1280×800` and Mobile `375×812`
- **Locales Checked:** English (`en`) and Bengali (`bn`)
- **Design Reference:** Stitch MCP project `LearnVow Web 05 Support` (`1202769670594585872`, 32 nodes).
- **RBAC Verified:** `/admin/settings` → `403`, `/admin/books` → `403`, NO `'Direct Hide / Unhide Book'` on `/admin/reports`.

## Cross-Cutting Fixes
1. **Desktop `1280×800` Table Fit:** Compacted columns and wrapped secondary actions into `ActionGroup` across `SupportTicketResource` (`1516px` → `894px`), `ReportResource` (`1114px` → `879px`), `ReviewResource` (`1008px` → `894px`), and `FaqResource` (`1242px` → `894px`) — zero clipped actions in EN or BN.
2. **Full EN/BN Localization:** Added missing `support.*` keys in `lang/en/support.php` and `lang/bn/support.php`, localized all actions/modals/filters/categories/reasons/dates with Bengali short months + `BnNumeral::convert()`.
3. **Accessibility & Quiet Daylight Theme (`sms-broadcast.blade.php`):** Added explicit `id`/`for` associations on every input (DevTools missing-label issues dropped from `19` → `0`), replaced inline hex colors with `var(--lv-*)`, changed `Launch Broadcast Campaign` from washed-out `warning` to `#0F5C73` `primary`, and set `min-height: 44px` on both submit buttons.

## Screen-by-Screen Summary

| Screen | Route | What Was Wrong | What Was Fixed | Still Open (Backend / Deferred) | Screenshot |
|---|---|---|---|---|---|
| `LV-072` | `/admin/support-tickets` | Table `1516px` vs `894px` clipped all actions; hardcoded `Escalate to Admin`; mixed `last_replied_at` | Put `subject` under `ticket_number`, toggled secondary columns, wrapped `reply`/`escalate` in `ActionGroup` (`894/894`), localized form/actions/dates | Average Response Time KPI & quick self-assign action (backend) | `qa-reports/screenshots/support/lv072-tickets-bn.png` |
| `LV-073` | `/admin/support-tickets/{record}` | Hardcoded EN header actions, modal heading, reply form, toast, `Guest`, and modal timestamps | Localized header actions, reply modal, close label (`বন্ধ করুন`), `Guest`, and BN timestamps (`২০ ডিসে ২০২৬, ১০:০১`) | Inline FAQ snippet insertion & linked Reader Plan/Order sidebar (backend) | `qa-reports/screenshots/support/lv073-thread-bn.png` |
| `LV-074` | `/admin/escalations` | Verified clean baseline (`846/846`, `#0F5C73` `44px` CTA, zero BN leaks) | None needed | Escalation status filter pills & inline handoff note composer (backend) | `qa-reports/screenshots/support/lv074-escalations-bn.png` |
| `LV-075` | `/admin/reports` | Table `1114px` vs `879px` clipped actions; raw `Book:`, `copyright`/`typo`, EN actions, ASCII `1` in overdue SLA | Put `details` under target, toggled `reviewer.name`, wrapped actions in `ActionGroup` (`879/879`), localized prefixes/reasons/filters/actions/SLA digits | Dedicated Support-only `"Escalate to Admin"` action on reports (backend) | `qa-reports/screenshots/support/lv075-reports-bn.png` |
| `LV-076` | `/admin/reviews` | Table `1008px` vs `894px` clipped actions; EN actions/filters & mixed `created_at` | Combined `title` under `book.title`, toggled `created_at`, wrapped actions in `ActionGroup` (`894/894`), localized actions/filters/dates | `"Verified Buyer"` badge & `"Mark Spoiler"` toggle (backend) | `qa-reports/screenshots/support/lv076-reviews-bn.png` |
| `LV-110` | `/admin/faqs` | Table `1242px` vs `894px` clipped actions; EN `Updated at`, raw `payments`/`general` badges, mixed dates | Combined `question_bn` under `question_en`, toggled `updated_at`, localized categories/labels/dates (`894/894`); preserved `'New faq'` EN label | Category filter pills & live `/help` preview link button (backend) | `qa-reports/screenshots/support/lv110-faqs-bn.png` |
| `LV-111` | `/admin/sms-broadcast` | Nearly full page untranslated in BN; washed-out `warning` CTA; inline hex; 19 missing-label issues | Full EN/BN localization, Quiet Daylight CSS vars, both `#0F5C73` `44px` CTAs, explicit `id`/`for` on all inputs (`0` errors, `0` issues) | Segment dropdown `<option>` strings from service remain EN | `qa-reports/screenshots/support/lv111-broadcast-bn.png`, `lv111-broadcast-mobile-bn.png` |
| `LV-112` | `/admin/login`, `/admin/profile` | Login & Profile verified Quiet Daylight (`#0F5C73`, `44px`, `0` overflow/errors) | Verified both views cleanly | Filament vendor 2FA widget description (`Authenticator app`, `Disabled`) remains EN | `qa-reports/screenshots/support/lv112-login-en.png`, `lv112-profile-bn.png` |
