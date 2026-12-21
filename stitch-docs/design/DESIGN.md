# LearnVow Design System — "Dhaka Electric" (`DESIGN.md`)

> **Locked Direction:** Direction 3 — **Dhaka Electric** (Contemporary Violet & Coral Consumer App)  
> **Brand:** **LearnVow** · **শেখার অঙ্গীকার**  
> **Platforms:** Web (responsive `360px`–`1440px`, Tailwind CSS v4) & Android (Material 3, `360×800` frames, Flutter).  
> **Guardrails:** Built 100% from zero — zero cream, zero forest green, zero amber brand CTAs. Always use formal Bengali pronoun **`আপনি`**, `"Account Balance"` / `"অ্যাকাউন্ট ব্যালেন্স"` (never `"wallet"`), and integer Taka (`৳৯৯`, `৳150`).

---

## 1. Fresh Brand Identity (Wordmark & Emblem)

- **Emblem (New — designed from zero):** Two rounded open-book pages folded inward to form a bold geometric **`V`** (symbolizing *Vow* + *Open Book*) in **Royal Violet (`#6D28D9`)**, crowned with a centered **Coral-Rose (`#E11D62`)** spark dot above the inner crease.
- **Wordmark:** Geometric sans (`DM Sans` Bold / `700`) **`LearnVow`** with tight `-0.02em` tracking; paired optionally with Bengali tagline **`শেখার অঙ্গীকার`** in `Anek Bangla` Medium (`500`).
- **Clear Space & Minimum Size:** Minimum emblem size `24dp` / `24px`; keep `8px` clear space around the lockup. In Dark theme, render the emblem in `#C4B5FD` with a `#FB7185` spark dot and `#F5F2FF` wordmark.

---

## 2. Color System (Light, Dark & Reader Sepia)

### 2.1 Light Theme (Default)

| Token | Hex | Web Tailwind Role | Android Material 3 Role | Contrast / Usage |
|---|---|---|---|---|
| `canvas` | `#FAFAFF` | `--color-canvas` | `background` / `surface` | Main page background |
| `surface` | `#FFFFFF` | `--color-surface` | `surfaceContainerLowest` | Primary cards, sheets, dialogs |
| `surface-tonal` | `#F1EFFA` | `--color-surface-tonal` | `surfaceContainerLow` | Highlighted cards, Continue Reading, nav pill |
| `surface-high` | `#E9E5F8` | `--color-surface-high` | `surfaceContainerHigh` | Hover states, search input fill |
| `border` | `#E2DCF5` | `--color-border` | `outlineVariant` | Subtle `1px`/`1dp` strokes & dividers |
| `ink` | `#181129` | `--color-ink` | `onSurface` | Primary text (`17.4:1` on `#FFFFFF`) |
| `ink-muted` | `#5B5270` | `--color-ink-muted` | `onSurfaceVariant` | Secondary copy, author names (`7.2:1` on `#FFFFFF`) |
| `primary` | `#6D28D9` | `--color-primary` | `primary` | Primary CTAs, active tabs, progress bars (`6.8:1` white text) |
| `primary-hover` | `#5B21B6` | `--color-primary-hover` | — | Button hover/pressed state |
| `on-primary` | `#FFFFFF` | `--color-on-primary` | `onPrimary` | Text/icons on primary buttons |
| `primary-soft` | `#EDE9FE` | `--color-primary-soft` | `primaryContainer` | Active chip fill, Premium pills |
| `on-primary-soft` | `#3B0764` | `--color-on-primary-soft` | `onPrimaryContainer` | Text on `primary-soft` (`12.8:1`) |
| `secondary` | `#E11D62` | `--color-secondary` | `secondary` | Trending/Audio/Streak badges, unread dots (`4.9:1` white text) |
| `on-secondary` | `#FFFFFF` | `--color-on-secondary` | `onSecondary` | Text/icons on secondary badges |
| `secondary-soft` | `#FFE4EE` | `--color-secondary-soft` | `secondaryContainer` | Soft rose highlight pills, promo tags |
| `on-secondary-soft` | `#881337` | `--color-on-secondary-soft` | `onSecondaryContainer` | Text on `secondary-soft` (`9.4:1`) |

### 2.2 Dark Theme

| Token | Hex | Material 3 Role | Usage |
|---|---|---|---|
| `canvas` | `#0E0A18` | `background` / `surface` | Deep obsidian plum canvas |
| `surface` | `#181228` | `surfaceContainerLow` | Cards, top/bottom bars |
| `surface-tonal` | `#231A38` | `surfaceContainerHigh` | Elevated containers, inputs |
| `border` | `#2D2446` | `outlineVariant` | `1px`/`1dp` borders |
| `ink` | `#F5F2FF` | `onSurface` | Primary text (`16.8:1` on `#0E0A18`) |
| `ink-muted` | `#B4A9CE` | `onSurfaceVariant` | Secondary text (`7.8:1` on `#181228`) |
| `primary` | `#C4B5FD` | `primary` | Primary CTAs & active indicators |
| `on-primary` | `#2E1065` | `onPrimary` | Text on dark primary (`10.2:1`) |
| `primary-soft` | `#3B1D7A` | `primaryContainer` | Tonal buttons, active pills |
| `on-primary-soft` | `#EDE9FE` | `onPrimaryContainer` | Text on `primary-soft` |
| `secondary` | `#FB7185` | `secondary` | Coral-rose highlights & unread badges |
| `on-secondary` | `#4C0519` | `onSecondary` | Text on dark secondary |

### 2.3 Reader Sepia Theme (Opt-In Inside Reader Canvas Only)

| Token | Hex | Usage |
|---|---|---|
| `sepia-canvas` | `#F3ECDC` | Low-glare warm sand page canvas |
| `sepia-chrome` | `#EAE0CA` | Top/bottom reader bar in Sepia |
| `sepia-border` | `#D9CCB2` | Hairline separators |
| `sepia-ink` | `#261F2E` | Reading prose ink (`12.6:1` contrast) |
| `sepia-muted` | `#63596E` | Chapter header, page counter, time left |
| `sepia-accent` | `#5B21B6` | Active progress bar & bookmark fill |

### 2.4 Semantic Status Colors (Status Only — Never Brand Primary)

| Semantic | Light FG / BG | Dark FG / BG | Usage |
|---|---|---|---|
| **Success** | `#15803D` / `#DCFCE7` | `#4ADE80` / `#143522` | Verified payment, Published, Delivered, Active device |
| **Warning** | `#B45309` / `#FEF3C7` | `#FBBF24` / `#3B280B` | Pending TrxID, Grace period, In Review, 48h SLA warning |
| **Error** | `#DC2626` / `#FEE2E2` | `#F87171` / `#3F1519` | Failed OTP, Duplicate TrxID, Rejected, Suspended/Banned |
| **Info** | `#2563EB` / `#DBEAFE` | `#60A5FA` / `#17284A` | Processing, Shipped, Pre-order, Info banners |
| **Highlights (4 Reader Colors)** | Soft Yellow `#FEF08A`, Mint `#BBF7D0`, Sky `#BAE6FD`, Rose `#FBCFE8` | Muted translucent equivalents (`35%` alpha) | Text selection highlights in EPUB reader |

---

## 3. Bilingual Typography (Bengali + English)

> **Rule:** Bundle self-hosted WOFF2 fonts on Web and TTF/OTF assets inside Android `assets/fonts/`. Never rely on system Bengali fonts.

- **Reading & Editorial Book Titles:** `'Tiro Bangla'`, `'Noto Serif Bengali'`, `'Literata'`, serif
- **UI, Headings, Buttons, Tables & Numerals:** `'Anek Bangla'`, `'Hind Siliguri'`, `'DM Sans'`, sans-serif
- **Monospace (TrxID, Codes, Audit Diffs):** `'JetBrains Mono'`, monospace

| Role | Size (Mobile / Desktop) | Weight | Line-Height (BN / EN) | Usage |
|---|---|---|---|---|
| `display` | `26px` / `36px` | `700` | `1.35` / `1.2` | Hero headlines, landing/Premium titles |
| `h1` | `22px` / `28px` | `700` | `1.4` / `1.25` | Page titles (one `<h1>` per web page) |
| `h2` | `18px` / `22px` | `600` | `1.45` / `1.3` | Section headers, rail titles |
| `h3` | `16px` / `18px` | `600` | `1.5` / `1.35` | Card titles, dialog headers |
| `body` | `16px` / `16px` | `400` | `1.65` / `1.5` | Standard UI copy (min `16px` mobile) |
| `reading-prose` | `18px` default (`5` steps: `15, 17, 19, 22, 26px`) | `400` | `1.75–1.9` / `1.6–1.75` | EPUB body text (`60–70ch` max line width) |
| `label` | `14px` / `14px` | `600` | `1.4` / `1.35` | Buttons, nav labels, form labels |
| `caption` | `12px` / `13px` | `500` | `1.45` / `1.35` | Author byline, badges, timestamps |

- **Numerals:** Use `font-variant-numeric: tabular-nums` on prices, tables, timers, and progress bars. When Bengali locale + Bengali numerals are enabled, convert **both** sides of ratios (`★ ৫/৫`, `২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠা`, `৳৯৯/মাস`).

---

## 4. Spacing, Layout Grid & Shape Tokens

- **Spacing Scale (`4px` base):** `4, 8, 12, 16, 20, 24, 32, 40, 48, 64px`.
- **Web Responsive Breakpoints:**
  - `360px–639px` (Mobile): `16px` side padding, 4-col grid, `12px` gutter, sticky bottom bar for Reader/Guest.
  - `640px–1023px` (Tablet): `24px` side padding, 8-col grid, `16px` gutter.
  - `1024px–1440px` (Desktop): `max-w-[1280px]` centered container, 12-col grid, `24px` gutter; staff dashboards use `260px` collapsible left rail + fluid content canvas.
- **Android (`360×800`, Material 3):** `16dp` horizontal margins, `12dp` card grid gap, `64dp` top app bar, `80dp` M3 bottom navigation bar, respect status-bar & gesture-nav safe insets.
- **Shape / Border Radius:**
  - Book cover images: `12px` (`12dp`) on cards, `16px` on Book Detail hero.
  - Standard cards & modals: `20px` (`20dp`).
  - Inputs & compact cards: `14px` (`14dp`).
  - Buttons, chips, nav indicators & badges: `9999px` (full pill).
- **Elevation:** Prefer tonal color contrast (`#FFFFFF` vs `#F1EFFA` + `1px` `#E2DCF5` border) over heavy drop shadows. Use subtle `0 8px 24px rgba(24,17,41,0.08)` only for floating modals, bottom sheets, and book detail hero covers.

---

## 5. Multi-Role Navigation Architecture (One Design System, 7 Roles)

- **Guest / Reader (Android):** 4-tab Material 3 Bottom Bar — **Home** (`হোম`), **Search/Browse** (`খুঁজুন`), **Library** (`লাইব্রেরি`), **Profile** (`প্রোফাইল`). Secondary features (Wishlist, Collections, Stats, Vocab, Clubs, Print Orders, Account Balance, Support) live cleanly inside **Library** & **Profile** hubs.
- **Guest / Reader (Web):** Clean top bar (`Logo` | `Browse`, `Categories`, `Free`, `Premium`, `Clubs` | Search bar | `EN|বাংলা` pill | Notification bell | Profile menu with **all** Reader links exposed on desktop — fixing the legacy desktop-dropdown gap).
- **Author (Add-On Role):** Same account with a prominent **"Switch to Author Studio / লেখক স্টুডিও"** tonal pill in Profile & desktop header. Inside Studio: left rail on Web / 4-tab bar on Android (`Dashboard`, `Books`, `Earnings`, `More`).
- **Admin / Support / Super Admin:** Responsive operational sidebar on Web (`260px`) and role-filtered Bottom Bar + Drawer on Android, with a clear **Role Badge** (`Admin` / `Support` / `Super Admin`) and `EN|বাংলা` switcher in the top bar. Server enforces every permission — restricted items are omitted and server-blocked (`403`).
- **Print Partner:** Isolated minimal workspace (`Assigned Orders`, `History`, `Profile`) with automatic post-login landing and bilingual `EN|বাংলা` toggle.

---

## 6. Core Component Standards

1. **Book Card (`2:3` Cover Ratio):**
   - Rounded `12px` WebP cover (`width`/`height` fixed, zero CLS), optional top-left **Coral-Rose** badge (`অডিও` / `প্রি-অর্ডার` / `-৩০%`) and bottom-left **Violet** pill (`Premium-এ আছে` or `ফ্রি`).
   - 2-line max title (`Tiro Bangla` / `Noto Serif Bengali`), 1-line muted author, star rating + effective Taka price (with strikethrough original price when on promotion; never shows `Free` for `৳0.00` balances).
2. **Continue Reading Card:** `20px` soft lilac `#F1EFFA` container, `56×84px` cover, rounded `6px` royal-violet progress bar, human-language progress (`আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)`), pill CTA.
3. **Manual bKash / Nagad Payment Card:** Numbered 3-step card with copyable dynamic merchant number, TrxID monospace input, duplicate/mismatch inline banner, and explicit note: *"যাচাইয়ের পর বই আনলক হবে"*.
4. **Account Balance (`অ্যাকাউন্ট ব্যালেন্স`) Ledger Row:** Clear `+৳৫০০` (success) / `-৳১৫০` (ink) tabular amount, timestamp, reference, never labeled `"wallet"`.
5. **Ad Placements (Non-Premium Only):**
   - **Web:** Clearly labeled `"Advertisement · বিজ্ঞাপন"` responsive AdSense card/strip on Home, Browse, Category, and Blog pages only.
   - **Android:** Clearly labeled `"Ad · বিজ্ঞাপন"` Material 3 **AdMob** native card/banner on Home, Browse, and Free tabs only.
   - **Reader / Paid Books / Premium Users:** **Zero ads.** Never place any ad inside the ebook, PDF, or audiobook reader without explicit owner approval.
6. **Staff Data Tables:** Desktop full table with sticky header & filter bar; automatically collapses into scannable `16px` action cards on `360px` Web and Android `360×800`.

---

## 7. Accessibility & Do / Don't Guardrails

### WCAG 2.2 AA Checklist
- Minimum **`48dp × 48dp`** tap targets on Android and **`44px × 44px`** on Web.
- Minimum `4.5:1` contrast for normal text, `3:1` for large text & UI borders; visible `2px` `#6D28D9` focus ring with `2px` offset for keyboard navigation.
- Every icon button includes a text label or `aria-label`/`Semantics`; never communicate status by color alone (always pair icon + text badge).
- Respect `prefers-reduced-motion`; keep animations `150–250ms` ease-out.

### Do / Don't
- **DO** keep reading canvases uncluttered (`#FFFFFF`, `#0E0A18`, `#F3ECDC`) with generous side margins and Bengali line-height `>= 1.75`.
- **DO** separate **Role**, **Plan**, and **Status** visually (e.g., `Reader · Free · Active`).
- **DO** use formal Bengali **`আপনি`** everywhere and `"অ্যাকাউন্ট ব্যালেন্স"` / `"Account Balance"`.
- **DON'T** reuse legacy cream (`#FDF8EE`), forest green (`#1B5E3B`), or amber (`#D97706`) brand colors.
- **DON'T** put ads inside the reader or show raw file paths/unmasked bKash/NID numbers.
- **DON'T** use informal `তুমি`/`তোমার`, emoji-only icons (use Material Symbols / Lucide SVG icons), or float currency formatting.
