<style>
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-400-normal.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-500-normal.woff2') format('woff2');
    font-weight: 500;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-600-normal.woff2') format('woff2');
    font-weight: 600;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Noto Sans Bengali';
    src: url('/fonts/noto-sans-bengali-bengali-700-normal.woff2') format('woff2');
    font-weight: 700;
    font-style: normal;
    font-display: swap;
}
:root {
    --lv-canvas: #F6F8FA;
    --lv-surface: #FFFFFF;
    --lv-surface-mist: #EDF2F6;
    --lv-border: #DCE4EC;
    --lv-ink: #111827;
    --lv-ink-muted: #526071;
    --lv-primary: #0F5C73;
    --lv-primary-hover: #0B4759;
    --lv-primary-soft: #E6F3F7;
    --lv-on-primary-soft: #083344;
    --lv-secondary: #5B6AD0;
    --lv-secondary-soft: #EEF0FC;
    --lv-on-secondary-soft: #2A347A;
    --lv-warn-bg: #FFFBEB;
    --lv-warn-border: #FCD34D;
    --lv-warn-text: #92400E;
    --lv-danger-bg: #FEF2F2;
    --lv-danger-border: #FCA5A5;
    --lv-danger-text: #991B1B;
}
.dark {
    --lv-canvas: #0B1117;
    --lv-surface: #121B24;
    --lv-surface-mist: #1A2633;
    --lv-border: #22303D;
    --lv-ink: #ECF2F8;
    --lv-ink-muted: #93A6B8;
    --lv-primary: #56C2DE;
    --lv-primary-hover: #7BD0E6;
    --lv-primary-soft: #103A48;
    --lv-on-primary-soft: #ECF2F8;
    --lv-secondary: #9AA6F8;
    --lv-secondary-soft: #222959;
    --lv-on-secondary-soft: #C7D2FE;
    --lv-warn-bg: rgba(120, 53, 15, 0.35);
    --lv-warn-border: rgba(217, 119, 6, 0.55);
    --lv-warn-text: #FDE68A;
    --lv-danger-bg: rgba(127, 29, 29, 0.35);
    --lv-danger-border: rgba(220, 38, 38, 0.55);
    --lv-danger-text: #FECACA;
}
:root, body, .fi-body {
    font-family: 'Inter', 'Noto Sans Bengali', ui-sans-serif, system-ui, sans-serif !important;
    background-color: var(--lv-canvas) !important;
    color: var(--lv-ink);
}
.lv-mono, code, pre {
    font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}
.fi-topbar nav {
    background-color: var(--lv-surface) !important;
    border-bottom: 1px solid var(--lv-border) !important;
    box-shadow: none !important;
}
.fi-sidebar {
    background-color: var(--lv-surface) !important;
    border-right: 1px solid var(--lv-border) !important;
}
.fi-sidebar-item-active > a {
    background-color: var(--lv-primary-soft) !important;
    color: var(--lv-primary) !important;
    border-radius: 0.75rem;
}
.fi-section, .fi-ta-ctn, .fi-wi-stats-overview-stat {
    background-color: var(--lv-surface) !important;
    border: 1px solid var(--lv-border) !important;
    border-radius: 14px !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03) !important;
}
.fi-simple-main .fi-btn,
.lv-page .fi-btn {
    min-height: 44px;
}
.fi-btn.fi-color-primary:not(.fi-outlined):not(.fi-btn-outlined),
.fi-btn-color-primary:not(.fi-outlined):not(.fi-btn-outlined) {
    background-color: var(--lv-primary) !important;
    color: #FFFFFF !important;
    border-color: transparent !important;
}
.fi-btn.fi-color-primary:not(.fi-outlined):not(.fi-btn-outlined):hover,
.fi-btn-color-primary:not(.fi-outlined):not(.fi-btn-outlined):hover {
    background-color: var(--lv-primary-hover) !important;
    color: #FFFFFF !important;
}
.dark .fi-btn.fi-color-primary:not(.fi-outlined):not(.fi-btn-outlined),
.dark .fi-btn-color-primary:not(.fi-outlined):not(.fi-btn-outlined) {
    color: #06242E !important;
}
.fi-btn.fi-color-primary:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn.fi-color-primary:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon,
.fi-btn-color-primary:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn-color-primary:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon {
    color: inherit !important;
}
.fi-btn.fi-color-info:not(.fi-outlined):not(.fi-btn-outlined),
.fi-btn-color-info:not(.fi-outlined):not(.fi-btn-outlined) {
    background-color: var(--lv-secondary) !important;
    color: #FFFFFF !important;
    border-color: transparent !important;
}
.fi-btn.fi-color-info:not(.fi-outlined):not(.fi-btn-outlined):hover,
.fi-btn-color-info:not(.fi-outlined):not(.fi-btn-outlined):hover {
    background-color: #4856B8 !important;
    color: #FFFFFF !important;
}
.fi-btn.fi-color-danger:not(.fi-outlined):not(.fi-btn-outlined),
.fi-btn-color-danger:not(.fi-outlined):not(.fi-btn-outlined) {
    background-color: #DC2626 !important;
    color: #FFFFFF !important;
    border-color: transparent !important;
}
.fi-btn.fi-color-danger:not(.fi-outlined):not(.fi-btn-outlined):hover,
.fi-btn-color-danger:not(.fi-outlined):not(.fi-btn-outlined):hover {
    background-color: #B91C1C !important;
    color: #FFFFFF !important;
}
.fi-btn.fi-color-info:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn.fi-color-info:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon,
.fi-btn-color-info:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn-color-info:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon,
.fi-btn.fi-color-danger:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn.fi-color-danger:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon,
.fi-btn-color-danger:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-label,
.fi-btn-color-danger:not(.fi-outlined):not(.fi-btn-outlined) .fi-btn-icon {
    color: inherit !important;
}
.fi-page,
.fi-main-ctn,
.fi-main,
.fi-wi,
.fi-wi-stats-overview,
.fi-wi-stats-overview-stat,
.fi-section,
.fi-section-content-ctn {
    min-width: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
}
.fi-wi-stats-overview-stat-label,
.fi-wi-stats-overview-stat-value,
.fi-wi-stats-overview-stat-description,
.fi-section-header-heading,
.fi-section-header-description {
    overflow-wrap: anywhere;
    word-break: break-word;
}
[x-cloak] {
    display: none !important;
}
.fi-modal-heading {
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    line-height: 1.35 !important;
}

.lv-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.625rem;
    line-height: 1.2;
}
.lv-brand-mark {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    flex-shrink: 0;
    border-radius: 8px;
    background-color: var(--lv-primary-soft);
    color: var(--lv-primary);
}
.lv-brand-mark svg {
    width: 20px;
    height: 20px;
    display: block;
}
.lv-brand-name {
    font-size: 1rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    color: var(--lv-ink);
    white-space: nowrap;
}
.lv-role-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 9999px;
    padding: 0.125rem 0.5rem;
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
}
.lv-role-pill--super {
    background-color: var(--lv-secondary-soft);
    color: var(--lv-on-secondary-soft);
}
.lv-role-pill--admin {
    background-color: var(--lv-primary-soft);
    color: var(--lv-on-primary-soft);
}
.lv-role-pill--support {
    background-color: var(--lv-surface-mist);
    color: var(--lv-ink-muted);
}

.lv-locale-switch {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 2px;
    border-radius: 9999px;
    border: 1px solid var(--lv-border);
    background-color: var(--lv-surface-mist);
    margin-right: 0.5rem;
}
.lv-locale-switch form {
    margin: 0;
    display: inline-flex;
}
.lv-locale-btn {
    border: 0;
    background: transparent;
    color: var(--lv-ink-muted);
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1;
    min-height: 30px;
    padding: 0 0.625rem;
    border-radius: 9999px;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 150ms ease, color 150ms ease;
}
.lv-locale-btn:hover {
    color: var(--lv-ink);
}
.lv-locale-btn--active {
    background-color: var(--lv-primary);
    color: #FFFFFF;
}
.dark .lv-locale-btn--active {
    color: #06242E;
}

.lv-page {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    width: 100%;
}
.lv-page--960 { max-width: 960px; margin-left: auto; margin-right: auto; }
.lv-page--880 { max-width: 880px; margin-left: auto; margin-right: auto; }
.lv-page--760 { max-width: 760px; margin-left: auto; margin-right: auto; }

.lv-card {
    background-color: var(--lv-surface);
    border: 1px solid var(--lv-border);
    border-radius: 14px;
    padding: 1.25rem 1.5rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}
.lv-card--compact {
    padding: 1rem 1.25rem;
}
.lv-card--primary-soft {
    background-color: var(--lv-primary-soft);
    border-color: var(--lv-primary);
    color: var(--lv-on-primary-soft);
}
.lv-banner {
    border-radius: 14px;
    padding: 1rem 1.25rem;
    font-size: 0.875rem;
    line-height: 1.5;
    border: 1px solid var(--lv-border);
}
.lv-banner--warn {
    background-color: var(--lv-warn-bg);
    border-color: var(--lv-warn-border);
    color: var(--lv-warn-text);
}
.lv-banner--danger {
    background-color: var(--lv-danger-bg);
    border-color: var(--lv-danger-border);
    color: var(--lv-danger-text);
}
.lv-banner--success {
    background-color: var(--lv-primary-soft);
    border-color: var(--lv-primary);
    color: var(--lv-on-primary-soft);
}
.lv-banner--info {
    background-color: var(--lv-secondary-soft);
    border-color: var(--lv-secondary);
    color: var(--lv-on-secondary-soft);
}
.lv-h2 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--lv-ink);
}
.lv-h3 {
    margin: 0;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--lv-ink);
}
.lv-muted {
    margin: 0.25rem 0 0;
    font-size: 0.875rem;
    color: var(--lv-ink-muted);
    line-height: 1.5;
}
.lv-xs {
    margin: 0.35rem 0 0;
    font-size: 0.75rem;
    color: var(--lv-ink-muted);
    line-height: 1.45;
}
.lv-accent {
    color: var(--lv-primary);
    font-weight: 600;
}
.lv-kpi-label {
    margin: 0;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--lv-ink-muted);
}
.lv-kpi-val {
    margin: 0.35rem 0 0;
    font-size: 1.375rem;
    font-weight: 700;
    color: var(--lv-ink);
    line-height: 1.25;
}
.lv-kpi-val--primary { color: var(--lv-primary); }
.lv-kpi-val--danger { color: #DC2626; }
.dark .lv-kpi-val--danger { color: #F87171; }

.lv-grid-2, .lv-grid-3, .lv-grid-4 {
    display: grid;
    gap: 1rem;
    grid-template-columns: minmax(0, 1fr);
}
@media (min-width: 640px) {
    .lv-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .lv-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (min-width: 768px) {
    .lv-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (min-width: 1024px) {
    .lv-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
.lv-span-2 { grid-column: span 1; }
@media (min-width: 640px) {
    .lv-span-2 { grid-column: span 2; }
}

.lv-label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--lv-ink);
    margin-bottom: 0.375rem;
}
.lv-input, .lv-select {
    display: block;
    width: 100%;
    min-height: 44px;
    padding: 0.5rem 0.875rem;
    border-radius: 10px;
    border: 1px solid var(--lv-border);
    background-color: var(--lv-surface-mist);
    color: var(--lv-ink);
    font-size: 0.875rem;
    box-sizing: border-box;
}
.lv-input:focus, .lv-select:focus {
    outline: none;
    border-color: var(--lv-primary);
    background-color: var(--lv-surface);
}
.lv-check {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    min-height: 44px;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--lv-ink);
    cursor: pointer;
}
.lv-check input[type="checkbox"] {
    width: 1rem;
    height: 1rem;
    accent-color: var(--lv-primary);
}
.lv-divider {
    border-top: 1px solid var(--lv-border);
    padding-top: 1rem;
    margin-top: 1rem;
}
.lv-row-between {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.lv-flex-wrap {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
}
.lv-sticky-bar {
    position: static;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.875rem 1.25rem;
    border-radius: 14px;
    border: 1px solid var(--lv-border);
    background-color: var(--lv-surface);
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}
.lv-btn-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 0.5rem 1.25rem;
    border-radius: 9999px;
    font-size: 0.875rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid transparent;
    transition: background-color 150ms ease, color 150ms ease;
}
.lv-btn-pill--primary {
    background-color: var(--lv-primary);
    color: #FFFFFF;
}
.lv-btn-pill--primary:hover {
    background-color: var(--lv-primary-hover);
}
.dark .lv-btn-pill--primary {
    color: #06242E;
}
.lv-btn-pill--secondary {
    background-color: var(--lv-secondary-soft);
    border-color: var(--lv-secondary);
    color: var(--lv-on-secondary-soft);
}
.lv-btn-pill--outline {
    background-color: var(--lv-surface-mist);
    border-color: var(--lv-border);
    color: var(--lv-ink);
}
.lv-btn-pill--outline:hover {
    border-color: var(--lv-primary);
    color: var(--lv-primary);
}
.lv-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 9999px;
    padding: 0.2rem 0.65rem;
    font-size: 0.75rem;
    font-weight: 600;
}
.lv-pill--teal {
    background-color: var(--lv-primary-soft);
    color: var(--lv-on-primary-soft);
}
.lv-pill--warn {
    background-color: var(--lv-warn-bg);
    color: var(--lv-warn-text);
}
.lv-pill--danger {
    background-color: var(--lv-danger-bg);
    color: var(--lv-danger-text);
}
.lv-empty {
    margin-top: 1rem;
    padding: 1rem 1.25rem;
    border-radius: 12px;
    border: 1px dashed var(--lv-border);
    background-color: var(--lv-canvas);
    color: var(--lv-ink-muted);
    font-size: 0.875rem;
}
.lv-table-wrap {
    margin-top: 1rem;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.lv-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
    font-size: 0.875rem;
}
.lv-table th {
    padding: 0.625rem 0.75rem;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--lv-ink-muted);
    border-bottom: 1px solid var(--lv-border);
    white-space: nowrap;
}
.lv-table td {
    padding: 0.75rem;
    border-bottom: 1px solid var(--lv-border);
    color: var(--lv-ink);
    vertical-align: middle;
}
.lv-pre {
    margin-top: 0.75rem;
    padding: 1rem;
    border-radius: 12px;
    border: 1px solid var(--lv-border);
    background-color: var(--lv-surface-mist);
    color: var(--lv-ink);
    font-size: 0.75rem;
    overflow: auto;
    line-height: 1.5;
}
@media (max-width: 640px) {
    .fi-main {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
        overflow-x: hidden !important;
    }
    .fi-section,
    .fi-section-content-ctn,
    .fi-section-content,
    .fi-grid,
    .fi-wi-stats-overview-stats-ctn {
        grid-template-columns: minmax(0, 1fr) !important;
        max-width: 100% !important;
        min-width: 0 !important;
    }
    .fi-section-header,
    .fi-grid-col,
    .fi-wi-stats-overview-stat {
        min-width: 0 !important;
        max-width: 100% !important;
    }
    .fi-section-not-contained > .fi-section-header,
    .fi-section-not-contained > .fi-section-content-ctn {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    .lv-locale-btn {
        min-height: 40px;
        padding: 0 0.75rem;
    }
    .fi-ta-ctn {
        overflow-x: auto !important;
    }
    .lv-card {
        padding: 1rem;
    }
}
</style>
