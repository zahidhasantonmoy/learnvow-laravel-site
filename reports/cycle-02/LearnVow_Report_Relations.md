# LearnVow Test Cycle-02 — Role × Role Relations Report (All 21 Pairs)

> **Target:** `https://vynixcore.top/` (`live-rbac-matrix.csv`, 462 rows) + isolated in-memory SQLite cross-role proofs (`c2-bug-proofs.json`) + 281-test Pest suite  
> **Date:** 2026-12-29 | **Verdict:** **NO-GO** (Route boundaries are 100% clean, **but** 7 cross-role handoff/privacy/money invariants FAIL!)

---

## 1. Complete 21-Pair Relation Matrix (§8 Template)

| # | Pair | Handoff Tested | Data Flow OK | Visibility Boundary OK | Action Boundary OK | Notification OK | Test IDs | Result |
|---:|---|---| :---: | :---: | :---: | :---: |---|---|
| 1 | **Guest – Reader** | `?redirect=` handoff, public Quote Card, private Club check | PASS | **FAIL** (private club `is_public=false` readable) | PASS (`302`/`401` on all private routes) | N/A | `B2-PAIR-001`, `B9-SEC-010` | **FAIL** |
| 2 | **Guest – Author** | Unpublished draft/rejected/taken-down book hidden; approved book live | PASS | PASS (zero KYC/bKash/email leak) | PASS (`302`/`401` on `/author/*`) | N/A | `B2-PAIR-002` | **PASS** |
| 3 | **Guest – Print Partner** | Guest hits `/print-partner/*` | PASS | PASS | PASS (`302 → /print-partner/login`) | N/A | `B2-PAIR-003` | **PASS** |
| 4 | **Guest – Admin** | Admin updates Categories/Banners/Books → Guest storefront | **FAIL** (dead `$banners`, 10–15m stale cache) | PASS | PASS (`302` on `/admin/*`) | N/A | `B2-PAIR-004`, `B4-MERCH-001` | **FAIL** |
| 5 | **Guest – Super Admin** | SA settings (`৳99`, `ai_llms_txt_enabled`, Maintenance) → Guest | **FAIL** (hardcoded `99`, unwired `ai_*`/`drm_*`) | PASS | PASS (`302` on all SA routes) | N/A | `B2-PAIR-005`, `C2-SUPER-004/007` | **FAIL** |
| 6 | **Guest – Support** | Support publishes FAQ / hides review → Guest `/help` & `/books/{slug}` | WARN (`/contact` not routed to tickets) | PASS | PASS (`302` on Support routes) | N/A | `B2-PAIR-006`, `C2-SUP-008` | **WARN** |
| 7 | **Reader – Author** | Buy → 80% royalty; Review → Reply; Follow → new-book alert; Self-gift | **FAIL** (self-gift royalty bypass `৳120`!) | **FAIL** (API `reviews/{id}/reply` leaks Reader `email`/`phone`!) | **FAIL** (self-gift allowed) | PASS (follower alert) | `B2-PAIR-007`, `C2-AUTH-001/004` | **FAIL (P0)** |
| 8 | **Reader – Print Partner** | POD order → tracking → delivered; Reader API privacy | **FAIL** (Partner missing COD `total_poisha`!) | WARN (API `/print-orders` exposes internal margins) | PASS (mutual `403`s) | WARN (hardcoded EN) | `B2-PAIR-008`, `C2-PP-002` | **FAIL (P1)** |
| 9 | **Reader – Admin** | Manual TrxID → verify → unlock; 7d refund → revoke | WARN (`PdfDownload` not revoked; neg wallet refund) | PASS (`/admin/readers` R/O) | PASS (Reader `403` on `/admin/*`) | WARN (hardcoded EN) | `B2-PAIR-009`, `C2-ADMIN-003/004` | **FAIL (P1)** |
| 10 | **Reader – Super Admin** | Device revoke, suspend/ban, >7d refund override | PASS | PASS | PASS (mass assignment blocked) | WARN | `B2-PAIR-010` | **PASS** |
| 11 | **Reader – Support** | Ticket create → Support reply → Escalate → Resolve; Reports | **FAIL** (`SUP-BUG-1` HTTP 500; `'in_progress'` crash) | **FAIL** (internal escalation note leaked to Reader!) | PASS (Support `403` on Finance) | **FAIL** (zero notifs!) | `B2-PAIR-011`, `C2-SUP-001..004` | **FAIL (P0)** |
| 12 | **Author – Print Partner** | `bd_pod` → Partner fulfills → Author `/author/print-copies` | **FAIL** (COD delivered credits `৳0` Author royalty!) | PASS (zero PII on `/author/print-copies`!) | PASS (mutual `403`) | N/A | `B2-PAIR-012`, `C2-PP-001` | **FAIL (P1)** |
| 13 | **Author – Admin** | Submit → Reject w/ reason → Resubmit → Approve; Payout R/O; bKash | **FAIL** (live edit of published book skips re-review!) | **FAIL (Live)** (unmasked bKash `ADM-SEC-1` drift on `0bd0324`) | PASS (`ADMIN-002` payout blocked!) | **FAIL** (no Author approve/reject notif) | `B2-PAIR-013`, `C2-ADMIN-001`, `C2-AUTH-003/006` | **FAIL (P1)** |
| 14 | **Author – Super Admin** | Payout request ≥৳500 → SA approve/pay; Suspend Author; Share % | **FAIL** (partial payout double-dip `৳600→৳500` leaves `৳600`!) | PASS (SA-only unmasked KYC) | PASS (SA-only) | WARN | `B2-PAIR-014`, `C2-SUPER-001` | **FAIL (P0)** |
| 15 | **Author – Support** | Support moderates review/report on Author book | PASS | PASS (Support sees zero KYC/earnings) | PASS (mutual `403`) | WARN | `B2-PAIR-015` | **PASS** |
| 16 | **Print Partner – Admin** | Admin assigns `bd_pod` → Partner `received→printing→ready→shipped→delivered` | WARN (blank tracking allowed; `print_pdf` assignable!) | PASS (Partner sees own `bd_pod` only) | PASS (forward-only enforced) | WARN | `B2-PAIR-016`, `C2-PP-004` | **WARN** |
| 17 | **Print Partner – Super Admin** | SA manages Partner user, audit logs, status override | PASS | PASS | PASS (mutual panel isolation) | N/A | `B2-PAIR-017` | **PASS** |
| 18 | **Print Partner – Support** | Support escalates delayed print to Admin; mutual isolation | PASS | PASS | PASS (`403` both ways) | N/A | `B2-PAIR-018` | **PASS** |
| 19 | **Admin – Super Admin** | Admin ops audited by SA; strict SA wall on 16 governance routes | PASS | PASS (live `403` on all 16 SA routes) | PASS (payout/share/suspend/roles/settings blocked) | N/A | `B2-PAIR-019`, `B1-ADMIN-020` | **PASS** |
| 20 | **Admin – Support** | Support escalates ticket → Admin inbox & Direct Hide wall | **FAIL** (ticket reply 500 + no Admin escalation notif) | PASS | PASS (Support `403` on 29 routes; Direct Hide Admin-only) | **FAIL** (no escalation notif!) | `B2-PAIR-020`, `C2-SUP-001/004` | **FAIL (P0)** |
| 21 | **Super Admin – Support** | SA governs Support users, SMS gateway & audits; Support bulk SMS | PASS | **FAIL** (Support sees all-user phones/emails in `/admin/sms-broadcast`!) | **WARN** (over-privileged broadcast) | N/A | `B2-PAIR-021`, `C2-SUP-005` | **FAIL (P1)** |

---

## 2. Pair Summary Totals

- **Total Pairs:** **21**
- **PASS:** **8** (`#2, #3, #10, #15, #17, #18, #19` + wait: 7 strict PASS + 2 WARN `#6, #16`) → **7 PASS · 2 WARN · 12 FAIL** (including **4 pairs blocked by P0 bugs**: `#7, #11, #14, #20`!)
- **What IS rock-solid:** **Every single route-level RBAC gate** across all 7 roles (live `462`-row `live-rbac-matrix.csv` had **0 unauthorized `200`s** on `/admin/*` or `/author/*`!).
- **What breaks cross-role invariants:** Money-loop gaps (self-gift, partial payout, COD royalty), privacy leaks (`reviews/{id}/reply`, `clubs/moderate`, `gifts/redeem`, internal escalation note, Support `/admin/sms-broadcast`), and workflow gaps (`ViewSupportTicket` 500, missing notifications, post-approval live edit).
