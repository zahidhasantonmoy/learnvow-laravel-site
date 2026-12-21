# LearnVow Web Design System — "Quiet Daylight" (`DESIGN.md`)

> **Locked Direction:** Direction 2 — **Quiet Daylight** (Minimalist Ocean-Slate Focus Studio)  
> **Platform:** **Web Only** — `1440px` desktop-first layout scaling seamlessly down to `360px` mobile.  
> **Brand:** **LearnVow** · **শেখার অঙ্গীকার** (designed 100% from zero; zero legacy cream, forest green, amber, or violet/coral carry-over).  
> **Non-Negotiable Copy Rules:** English is the default root locale (`/`), Bengali is first-class (`/bn`). Always use formal Bengali pronoun **`আপনি`**, label balances `"Account Balance"` / `"অ্যাকাউন্ট ব্যালেন্স"` (never `"wallet"`), format money in integer Taka (`৳99`, `৳150`, `৳৯৯`, `৳১৫০`), and **never place ads inside the reader**.

---

## 1. Fresh LearnVow Logo (Wordmark & Emblem)

- **Emblem (New — designed from zero):** A crisp geometric folded-page mark in **Deep Ocean Slate-Teal (`#0F5C73`)** — two symmetrical minimalist planes angled into an open book/chevron with a clean `1.5px` light spine cut.
- **Wordmark:** Balanced humanist sans (`Inter` SemiBold `600`, `-0.02em` tracking) **`LearnVow`** in Charcoal Slate (`#111827`). Optional subtle Bengali tagline **`শেখার অঙ্গীকার`** in `Noto Sans Bengali` Medium (`500`, `#526071`).
- **Dark Theme Lockup:** Emblem in `#56C2DE`, wordmark in `#ECF2F8`, tagline in `#93A6B8`.
- **Sizing & Clear Space:** Minimum emblem size `24px`; `32px` standard in `1440px` desktop header; minimum `8px` clear space around lockup.

---

## 2. Color Tokens (Light, Dark & Reader Sepia)

### 2.1 Light Theme (Default)

| Token | Hex | CSS Variable (`@theme`) | Contrast / Usage |
|---|---|---|---|
| `canvas` | `#F6F8FA` | `--lv-canvas` | Cool ice-mist page background |
| `surface` | `#FFFFFF` | `--lv-surface` | Primary cards, header, modals, reading page |
| `surface-mist` | `#EDF2F6` | `--lv-surface-mist` | Elevated tonal blocks, inputs, metric strips |
| `border` | `#DCE4EC` | `--lv-border` | Subtle `1px` dividers and card strokes |
| `ink` | `#111827` | `--lv-ink` | Primary headings & body text (`17.7:1` on `#FFFFFF`) |
| `ink-muted` | `#526071` | `--lv-ink-muted` | Secondary copy, author bylines, metadata (`6.4:1` on `#FFFFFF`) |
| `primary` | `#0F5C73` | `--lv-primary` | Primary CTAs, active tabs, links, progress bars (`7.5:1` white text) |
| `primary-hover` | `#0B4759` | `--lv-primary-hover` | Button hover / pressed state |
| `on-primary` | `#FFFFFF` | `--lv-on-primary` | Text/icons on primary fills |
| `primary-soft` | `#E6F3F7` | `--lv-primary-soft` | Active pills, subtle focus callouts, hover tint |
| `on-primary-soft` | `#083344` | `--lv-on-primary-soft` | Text on `primary-soft` (`12.2:1`) |
| `secondary` | `#5B6AD0` | `--lv-secondary` | Periwinkle accent for LearnVow Premium badges & upsells (`4.7:1` white text) |
| `secondary-soft` | `#EEF0FC` | `--lv-secondary-soft` | Soft periwinkle container for Premium cards & pills |
| `on-secondary-soft` | `#2A347A` | `--lv-on-secondary-soft` | Text on `secondary-soft` (`9.6:1`) |

### 2.2 Dark Theme

| Token | Hex | CSS Variable | Usage |
|---|---|---|---|
| `canvas` | `#0B1117` | `--lv-canvas` | Deep slate-night background |
| `surface` | `#121B24` | `--lv-surface` | Cards, sticky header, modals |
| `surface-mist` | `#1A2633` | `--lv-surface-mist` | Elevated containers, inputs |
| `border` | `#22303D` | `--lv-border` | Subtle `1px` borders |
| `ink` | `#ECF2F8` | `--lv-ink` | Primary text (`16.5:1` on `#0B1117`) |
| `ink-muted` | `#93A6B8` | `--lv-ink-muted` | Secondary text (`7.2:1` on `#121B24`) |
| `primary` | `#56C2DE` | `--lv-primary` | Primary buttons & active indicators |
| `on-primary` | `#06242E` | `--lv-on-primary` | Text on dark primary (`9.8:1`) |
| `primary-soft` | `#103A48` | `--lv-primary-soft` | Active chip tint & subtle banners |
| `secondary` | `#9AA6F8` | `--lv-secondary` | Premium accent on dark |
| `secondary-soft` | `#222959` | `--lv-secondary-soft` | Dark Premium container |

### 2.3 Reader Sepia Theme (Opt-In Inside Reader Canvas Only)

| Token | Hex | Usage |
|---|---|---|
| `sepia-canvas` | `#F2EAD7` | Low-glare warm sandstone reading surface |
| `sepia-chrome` | `#E8DEC6` | Slim reader top/bottom chrome bar |
| `sepia-border` | `#D6C9AD` | Hairline chrome dividers |
| `sepia-ink` | `#24211B` | High-comfort prose ink (`12.8:1` contrast) |
| `sepia-muted` | `#5C5446` | Chapter subtitle, progress & time-left text |
| `sepia-accent` | `#0F5C73` | Progress bar & active bookmark fill |

### 2.4 Semantic Status Colors (Status Indicators Only)

| Semantic | Light FG / BG | Dark FG / BG | Usage |
|---|---|---|---|
| **Success** | `#15803D` / `#DCFCE7` | `#4ADE80` / `#123322` | Verified TrxID, Published, Delivered, Synced |
| **Warning** | `#B45309` / `#FEF3C7` | `#FBBF24` / `#38260A` | Pending verification, 3-day grace, In Review, 48h SLA |
| **Error** | `#DC2626` / `#FEE2E2` | `#F87171` / `#3E1519` | Invalid OTP, Duplicate TrxID, Rejected, Suspended |
| **Info** | `#0369A1` / `#E0F2FE` | `#38BDF8` / `#0E2D44` | Pre-order, Processing, Shipped, Offline notice |
| **Reader Highlights (4 Colors)** | Soft Yellow `#FEF08A`, Mint `#BBF7D0`, Ice Blue `#BAE6FD`, Soft Rose `#FBCFE8` | Translucent `35%` alpha in Dark | Selection highlights in EPUB reader |

---

## 3. Bilingual Typography (English + Bengali)

> Self-hosted bundled WOFF2 fonts — never rely on Google Fonts at runtime or system Bengali fallbacks.

- **Reading Prose & Editorial Book Titles:** `'Noto Serif Bengali'`, `'Source Serif 4'`, Georgia, serif
- **UI, Navigation, Buttons, Tables & Numerals:** `'Noto Sans Bengali'`, `'Inter'`, system-ui, sans-serif
- **Monospace (TrxID, Codes, Audit Diffs):** `'JetBrains Mono'`, ui-monospace, monospace

| Scale Token | Desktop (`1440px`) | Mobile (`360px`) | Weight | Line-Height (EN / BN) | Usage |
|---|---|---|---|---|---|
| `display` | `36px` | `26px` | `700` | `1.2` / `1.38` | Hero & Premium landing headlines |
| `h1` | `28px` | `22px` | `700` | `1.25` / `1.42` | Single `<h1>` per page |
| `h2` | `22px` | `18px` | `600` | `1.3` / `1.48` | Section / rail headings |
| `h3` | `18px` | `16px` | `600` | `1.35` / `1.52` | Card & modal headings |
| `body` | `16px` | `16px` | `400` | `1.55` / `1.70` | UI copy (never below `16px` on mobile) |
| `reading` | `19px` default (`5` steps: `15, 17, 19, 22, 26px`) | `18px` default | `400` | `1.70` / `1.88` | EPUB prose (`62–68ch` max width) |
| `label` | `14px` | `14px` | `600` | `1.35` / `1.45` | Buttons, tabs, nav links, form labels |
| `caption` | `13px` | `12px` | `500` | `1.35` / `1.48` | Author bylines, badges, timestamps |

- **Bengali Matra & Numeral Hygiene:** Give Bengali buttons/chips `2px` extra vertical breathing room so top matras and below-base vowel signs never clip. Use `font-variant-numeric: tabular-nums`; in Bengali locale with Bengali numerals enabled, convert **both sides** of ratios (`★ ৪.৭/৫`, `২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায়`, `৳৯৯/মাস`).

---

## 4. Desktop-First (`1440px`) & Mobile (`360px`) Grid, Spacing & Shapes

- **Spacing Scale (`4px` base):** `4, 8, 12, 16, 20, 24, 32, 40, 48, 64px`.
- **`1440px` Desktop Grid (Primary Web Design Frame):**
  - Container: `max-width: 1320px` centered (`60px` outer breathing room on `1440px`).
  - Columns: `12` columns, `24px` gutter.
  - Book catalog rails: `5` cards per row on Home/Browse (or `4` cards beside a `280px` filter sidebar).
  - Reader canvas: `max-width: 720px` centered inner white sheet over `#F6F8FA` matte (optimal `62–68ch` line length).
  - Staff dashboards (Admin / Support / Super Admin / Author Studio): `260px` fixed collapsible left rail + fluid content grid (`max-w-[1120px]`).
- **`360px` Mobile Web Grid:**
  - Container: full-width with `16px` left/right padding (`328px` content width).
  - Columns: `4` columns, `12px` gutter; zero horizontal page overflow (`scrollWidth <= innerWidth`).
  - Book grids: `2` columns (`158px` cards) or clean horizontal scroll rails (`136px` cards peeking next card).
  - Sticky bottom primary CTA bars on Book Detail & Checkout (`min-height: 64px` + safe area).
- **Border Radius & Elevation:**
  - Cards & panels: `14px` (`1px solid #DCE4EC`, flat or ultra-subtle `0 2px 8px rgba(17,24,39,0.04)`).
  - Book covers (`2:3` aspect ratio): `10px` on cards, `14px` on Book Detail hero (with soft `0 12px 28px rgba(15,92,115,0.10)`).
  - Inputs & compact cards: `10px`.
  - Buttons, pills, category chips & badges: `9999px` (full pill).

---

## 5. Header & 7-Role Navigation Architecture (Web)

### Public & Reader Header (`1440px` Desktop)
- Height `72px`, sticky `#FFFFFF`, `1px solid #DCE4EC` bottom border.
- **Left:** Fresh LearnVow folded-page logo + `LearnVow` wordmark.
- **Center-Left:** `Home`, `Browse`, `Free Books`, `Premium`, `Book Clubs` (`gap: 24px`).
- **Center-Right:** Pill search input (`#EDF2F6`, `320px` wide) with Bangla/English placeholder and search icon.
- **Right:**
  - `EN | বাংলা` pill toggle (active locale tinted `#E6F3F7` with `#0F5C73` text).
  - **Guest:** `Log in` (outlined pill) + `Start Free Trial` (filled `#0F5C73` pill).
  - **Logged-in Reader:** Notification bell (unread count dot) + Avatar menu exposing **every** Reader destination on desktop (`My Library`, `Offline Library`, `Wishlist`, `Collections`, `Reading Stats`, `Vocabulary`, `Account Balance`, `Orders`, `Print Orders`, `Refer & Earn`, `Support`, `Profile & Devices`, plus **"Switch to Author Studio"** pill if approved Author, and `Log out`).

### Mobile Header (`360px`)
- Height `56px`, `#FFFFFF`, `1px` bottom border: Hamburger drawer trigger + compact LearnVow logo left; Search icon + compact `EN/বাং` pill + Notification/Avatar right.
- Slide-over navigation drawer (`300px` wide) with Role/Plan/Status chip at top (`Reader · Free · Active`), all Reader links, Author Studio switch, and `Log out`.

### Staff & Partner Workspaces (Web)
- **Author Studio:** `260px` left sidebar (`Dashboard`, `My Books`, `Audio`, `Analytics`, `Reviews`, `Earnings`, `Payouts`, `Promotions`, `Settings`, `Tax/KYC`, `Print Copies`) + `"Back to Reader"` link.
- **Admin / Support / Super Admin:** `260px` role-scoped sidebar with clear Role pill (`Admin` / `Support` / `Super Admin`), `EN | বাংলা` switcher, and server-enforced navigation visibility.
- **Print Partner:** Clean top bar (`Assigned Orders`, `History`, `Profile`, `EN | বাংলা`, `Log out`).

---

## 6. Core Web Components & Guardrails

1. **Book Card (`2:3` Cover):** `10px` rounded cover with fixed dimensions (zero CLS), optional top-left badge (`Free` in `#E6F3F7`/`#083344`, `Audio` in `#EDF2F6`/`#111827`, `-25%` in `#FEE2E2`/`#DC2626`), bottom-left periwinkle pill (`Included in Premium` / `Premium-এ আছে`), 2-line serif title, 1-line muted author, star rating + effective Taka price (with strikethrough original price on promos).
2. **Continue Reading Card:** White `#FFFFFF` `14px` card with `1px #DCE4EC` border, `72×108px` cover, calm `6px` ocean-teal (`#0F5C73`) progress bar, human-language progress (`You are on page 96 of 240 (40%)`), filled `#0F5C73` pill CTA.
3. **LearnVow Premium Banner:** Soft periwinkle `#EEF0FC` `14px` card with `1px #D6DBFA` border, `#2A347A` heading, `৳99/month · 7-day free trial · Ad-free reading`, filled `#5B6AD0` pill CTA.
4. **AdSense Placement (Free / Guest Only):** Clearly labeled `"Advertisement · বিজ্ঞাপন"` inside a quiet `#FFFFFF` `14px` card with `1px #DCE4EC` border on Home, Browse, Category, and Blog pages only. **Hidden for Premium subscribers. Strictly ZERO ads inside any reader or audiobook player.**
5. **Accessibility (WCAG 2.2 AA):** Min `44×44px` tap targets, visible `2px solid #0F5C73` focus ring (`2px` offset), semantic landmarks (`<header>`, `<nav>`, `<main>`, `<footer>`), single `<h1>`, `prefers-reduced-motion`, never convey status by color alone.
6. **Do / Don't:**
   - **DO** keep whitespace generous and borders whisper-quiet (`#DCE4EC`).
   - **DO** display Role, Plan, and Status separately (`Reader · Free · Active`).
   - **DON'T** use legacy cream (`#FDF8EE`), forest green (`#1B5E3B`), amber (`#D97706`), or purple/coral brand colors.
   - **DON'T** place ads in the reader, expose raw file paths, use `"wallet"`, or use informal Bengali `তুমি`.
