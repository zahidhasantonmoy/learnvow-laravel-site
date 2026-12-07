---
trigger: glob
globs: laravel/resources/views/**,laravel/resources/js/**,laravel/public/robots.txt
description: SEO/GEO metadata, responsive 375px/1280px layout, accessibility, and web reader console cleanliness rules for LearnVow frontend views.
---

# LearnVow SEO, Mobile & UI Rules

## 1. Design System & Responsive Layout
- **Brand tokens:** Warm cream paper `#FDF8EE` / `#FAF5EA`, deep green `#1B5E3B` / `#0D3A26`, navy `#14304A`, amber CTA `#D97706` / `#E9A13B`. Self-hosted Bengali woff2 fonts (`Hind Siliguri` / `Noto Sans Bengali` UI, `Noto Serif Bengali` / `Literata` reading) — never load Google Fonts at runtime.
- **Zero horizontal overflow:** Every page MUST satisfy `scrollWidth <= innerWidth` at both **Desktop (`1280×800`)** and **Mobile (`375×812`)**. Keep authenticated desktop header items grouped inside the Account dropdown rather than adding flat unwrapped buttons.
- **Mobile-first ergonomics:** Minimum `min-h-12` (48dp) tap targets, visible text labels next to icons, and keep `Reading Circles` + `Digits: 123 / সংখ্যা: ১২৩` toggle accessible in the mobile drawer.

## 2. Accessibility & Browser Console Cleanliness
- Every `<input>`, `<select>`, and `<textarea>` MUST have a matching `<label for="...">` or `aria-label`. Never contradict HTML `required` attributes with `"(optional)"` in the label text.
- **Zero console errors:** Never register deprecated `unload` listeners in `reader.js` or views (remap/use `pagehide`) so Chrome never emits `Permissions policy violation: unload`.

## 3. SEO & GEO Compliance
- **Public pages (indexable):** Must render server-side HTML (never SPA-only), single `<h1>`, unique `<title>` & `<meta name="description">`, `canonical`, `hreflang` (`en`, `bn`, `x-default`), Open Graph + Twitter tags with `/images/og-default.png` (1200×630) fallback (never `favicon.ico`), and valid JSON-LD (`Book`, `Person`, `BreadcrumbList`, `ItemList`, `FAQPage`, `Organization`, `WebSite`).
- **Private pages (`noindex`):** Pass `'noIndex' => true` to `layouts.app` on `/reader/`, `/audiobook/`, `/checkout/`, `/wallet/`, `/orders/`, `/account/`, `/my-library`, `/author/`, `/support/`, and `/admin/`.
- **`robots.txt`:** Always use an absolute `Sitemap: https://vynixcore.top/sitemap.xml` URL; allow AI answer crawlers (`OAI-SearchBot`, `PerplexityBot`, `ClaudeBot`, `Google-Extended`) and block training-only crawlers (`GPTBot`, `CCBot`, `Bytespider`).
