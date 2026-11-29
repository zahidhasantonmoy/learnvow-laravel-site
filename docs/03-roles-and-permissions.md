# LearnVow — Roles and Permissions (well thought-through, 2026-11-11)

**Status: APPROVED by the user on 2026-11-17. Revised 2026-11-21: no Phase 2 — all 7 roles are launch roles (user: "Phase 2 bole kichu nai, sob eksathei korte chai").** This is the final role model for building. Role = what you can DO, Plan = what you can READ, Status = account state.

## The one rule everything follows

**Role = what you can DO. Plan = what you can READ. Status = your account state.**
Never mix these three. That is where most small apps go wrong.

- A role is a job in the system: Reader, Author, Admin, Super Admin, Support / Moderator, Print Partner.
- A plan is a purchase: Free, Pay-per-book, Premium (৳99/month, 7-day free trial).
- A status is a state: active, trial, expired, suspended, banned, pending-approval.

A pay-per-book reader and a Premium subscriber are the SAME role (Reader) with a different plan. Changing plan never changes the role, the account, or the library.

## Roles at launch — 7 system roles

### 1. Guest — not a logged-in role
- Can: browse books, search, read free sample pages, see prices, register / login.
- Cannot: buy, read a full paid book, bookmark, save progress, publish, see any dashboard.
- Why it matters: Google and new visitors must see the catalogue without an account. No data is stored for a Guest.

### 2. Reader — the default role for every logged-in user
- Can: read free books, buy books one by one, read bought books forever, listen to bought audiobooks, keep My Library, bookmarks, highlights, reading progress, order print copies, buy/renew Premium, cancel Premium, contact support, change own profile/password.
- Plans inside Reader (same account, same role):
  - **Free:** free books only.
  - **Pay-per-book:** free books + every book bought individually. Bought books stay even if Premium is never taken.
  - **Premium (৳99/month, 7-day trial):** free books + all paid ebooks + all audiobooks, ad-free, while the subscription is active. When it expires, bought books stay, Premium-only access stops.
- Cannot: publish a book, see other users, see earnings, approve anything, touch payments of others.
- Why Reader is the base: every Author is also a Reader, every Admin test account is also a Reader. One login, one library.

### 3. Author — an ADD-ON role on the same Reader account (not a separate account)
- How you get it: a Reader applies from Author Studio (name, bKash number, ID/contract). Admin approves. Until approval, the role is "pending" — the user can still read, but cannot publish.
- Can: publish ebooks/audiobooks, set price, set print permission (allow POD / allow licensed PDF download / no print), edit own books, see own sales, own reading-time share, own earnings, request payout.
- Earnings: per-book sale = 80% of net (price minus payment fee). Subscription reading = share of the monthly author pool (80% of subscription revenue after fees), divided by reading time — only counted if a reader reads at least 10 minutes or 10% of the book. Payout monthly via bKash, minimum ৳500, approved by Super Admin.
- Cannot: publish without approval, see other authors' sales/earnings, see readers' personal data, approve own books, change the 80% share, touch platform settings.
- Why add-on, not separate: if Author were a separate account, an author could not read books, and a reader who becomes an author would lose their library. One person, one account, two hats — Reader + Author.

### 4. Admin — operations staff (only when you hire someone; at launch, you do this job)
- Can: approve/reject books and author applications, verify manual payments (bKash/Nagad TrxID), manage orders, print orders, subscriptions, categories, banners, users, and reply to support.
- Cannot: change system settings, change prices or the 80% share, create or remove Admins, approve payouts, see full payment numbers / TrxID history beyond the job, export user data.
- Why the limit matters: an Admin who can approve payouts can pay themselves. Money decisions stay with the owner only.

### 5. Super Admin / Owner — you, and only you
- Can: everything Admin can do, plus settings, prices, the 80% share, subscription price, create/remove Admins, approve payouts, view all reports, suspend/ban a user or author, delete a book.
- At launch you are both Admin and Super Admin. That is fine for one person — but keep the two roles separate in code from day one, so that when you hire an Admin later, you only give them the Admin role and nothing more.
- Rule: there must always be exactly one Super Admin account (yours). Never share its login.

## Launch roles — Support and Print Partner (added 2026-11-21; no Phase 2)

The roles exist in the system from day one, so they never have to be bolted on later. A person is only *assigned* to them when the job actually exists (a support hire, a print partner) — but the role, its dashboard and its permissions are built at launch.

### 6. Support / Moderator
- Can: reply to support messages, review reported books/reviews, hide a reported book until Admin checks it.
- Cannot: payments, orders, payouts, user data export, settings.

### 7. Print Partner (external)
- Can: see only the print orders assigned to them, update print/delivery status.
- Cannot: see books, readers, payments, earnings, or any other order.

## Edge cases — decided now, so they do not become bugs later

1. **A reader buys a book, then takes Premium:** bought books stay bought. Premium adds access to the rest. Cancelling Premium removes only the Premium access.
2. **Premium expires mid-book:** the reader keeps the place/bookmark, but cannot open a Premium-only book again until renewal — unless they bought that book.
3. **An author reads another author's book:** normal Reader rules apply. Authors do not get free access to other authors' paid books.
4. **An author buys their own book:** not allowed — it would fake sales and earnings.
5. **A book is rejected / removed:** readers who bought it keep access (they paid for it). New sales stop.
6. **An author is suspended:** their books stop selling, but existing buyers keep access. Earnings already earned are still paid, after review.
7. **A user is banned:** login stops, Premium stops, no refund of the current month unless Super Admin decides otherwise.
8. **Two people, one phone number:** one account per phone number. An author payout goes to the bKash number on that one account only.
9. **Manual payment (launch):** a Reader pays by bKash/Nagad Send Money and submits TrxID. Admin verifies it and only then activates the book/subscription. No TrxID, no access — no exceptions, not even for the owner’s friends.

## Permission summary

| What | Guest | Reader | Author | Admin | Super Admin | Support | Print Partner |
|---|---|---|---|---|---|---|---|
| Browse / sample | Yes | Yes | Yes | Yes | Yes | Yes | — |
| Read free books | No | Yes | Yes | Yes | Yes | — | — |
| Buy a book | No | Yes | Yes | — | — | — | — |
| Read Premium books | No | With Premium | With Premium | — | — | — | — |
| Publish a book | No | No | Yes (approved) | No | Yes | No | No |
| See own earnings | No | No | Yes (own only) | No | Yes (all) | — | — |
| Verify TrxID payment | No | No | No | Yes | Yes | No | No |
| Approve books/authors | No | No | No | Yes | Yes | No | No |
| Approve payout | No | No | No | No | Yes | No | No |
| Change price / 80% share | No | No | No | No | Yes | No | No |
| Create / remove Admin | No | No | No | No | Yes | No | No |
| Reply to support | No | No | No | Yes | Yes | Yes | No |
| Review reported books / hide book | No | No | No | Yes | Yes | Yes | No |
| See assigned print orders | No | No | No | Yes | Yes | No | Yes (assigned only) |

## Final recommendation

Launch with all 7 roles, with Author as an add-on to Reader. Support / Moderator and Print Partner exist from day one — assign a person to them only when the job exists. Keep Super Admin to one account only.
