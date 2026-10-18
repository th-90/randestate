{{-- Admin chrome overrides — spec: audits/2026-10-08-ux-designer-dashboard-restyle-spec.md
     (amending audits/2026-10-08-ux-designer-admin-sidebar-spec.md).
     Unlayered on purpose: Filament's component CSS lives in @layer components,
     and unlayered normal declarations beat layered ones, so no !important. --}}
<style>
    :root {
        /* ModernAdmin canvas/surface — cool, template-identical. */
        --admin-canvas: #f0f4f9;
        --admin-sidebar: #051831;
        --admin-track: #f0f4f9;
        /* Prose + card tokens. */
        --admin-heading: #0f172a;
        --admin-subtle: #64748b;
        --admin-band-muted: #475569;
        --admin-card-bg: #ffffff;
        --admin-card-line: #e2e8f0;
        --admin-card-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --admin-card-shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --admin-card-radius: 0.375rem;
        /* Table. */
        --admin-th-bg: #f8fafc;
        --admin-th-fg: #64748b;
        --admin-row-line: #f1f5f9;
        --admin-row-hover: #f1f5f9;
        /* Chrome. */
        --admin-line: #8b857a;
        --admin-muted: #57534e;
        --admin-topbar-line: #8b857a;
        /* Topbar locale toggle. */
        --admin-hover-bg: rgba(29, 78, 216, 0.08);
        --admin-active-bg: #1d4ed8;
        --admin-active-fg: #ffffff;
        --admin-focus: #2563eb;
        /* Sidebar-scoped tokens — the navy island (light values on #051831). */
        --admin-side-fg: rgba(255, 255, 255, 0.85);
        --admin-side-group: rgba(255, 255, 255, 0.6);
        --admin-side-icon: rgba(255, 255, 255, 0.7);
        --admin-side-hover: rgba(255, 255, 255, 0.08);
        --admin-side-active: #2563eb;
        --admin-side-on-active: #ffffff;
        --admin-side-focus: #60a5fa;
    }

    .dark {
        --admin-canvas: #0b0e14;
        --admin-sidebar: #1d2431;
        --admin-track: #0b0e14;
        --admin-heading: #f8fafc;
        --admin-subtle: #94a3b8;
        --admin-band-muted: #94a3b8;
        --admin-card-bg: #1e293b;
        --admin-card-line: #334155;
        --admin-card-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.3);
        --admin-th-bg: #0f172a;
        --admin-th-fg: #94a3b8;
        --admin-row-line: rgba(255, 255, 255, 0.05);
        --admin-row-hover: #334155;
        --admin-topbar-line: #6b7488;
        --admin-line: #6b7488;
        --admin-muted: #b8bfcb;
        --admin-hover-bg: rgba(96, 165, 250, 0.14);
        --admin-active-bg: #2563eb;
        --admin-active-fg: #ffffff;
        --admin-focus: #60a5fa;
        --admin-side-fg: #f2f4f8;
        --admin-side-group: #979eab;
        --admin-side-icon: #b8bfcb;
        --admin-side-hover: rgba(96, 165, 250, 0.14);
        --admin-side-active: #2563eb;
        --admin-side-focus: #60a5fa;
    }

    /* Page canvas + 60px header — one --topbar-height declaration re-points all
       7 consumers (topbar height, desktop sidebar offset, drawer header,
       scroll-margin, layout min-heights) so nothing desyncs. */
    .fi-body {
        --topbar-height: 60px;
        background-color: var(--admin-canvas);
    }

    /* Navy island: template's dark sidebar against the cool canvas (17.06:1),
       hairline kept — clears 3:1 on both sides (5.21 navy / 3.28 canvas). */
    .fi-sidebar {
        background-color: var(--admin-sidebar);
        border-inline-end: 1px solid var(--admin-line);
    }

    /* Mobile drawer header uses the same fill as the nav. */
    .fi-body-has-topbar .fi-sidebar-header {
        background-color: var(--admin-sidebar);
    }

    /* Drawer logo inverted onto the navy header (template parity). */
    .fi-body-has-topbar .fi-sidebar-header .fi-logo img {
        filter: brightness(0) invert(1);
    }

    /* Topbar seam: kill Filament's ~1.03:1 shadow/ring, add the audited hairline. */
    .fi-topbar {
        box-shadow: none;
        border-bottom: 1px solid var(--admin-topbar-line);
    }

    /* Template page title 1.5rem/600. */
    .fi-header-heading {
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: 0;
        color: var(--admin-heading);
    }

    /* Sidebar states — label/icon colours, hover, active pill, focus ring. */
    .fi-sidebar-group-label {
        color: var(--admin-side-group);
    }

    .fi-sidebar-item-btn {
        color: var(--admin-side-fg);
    }

    .fi-sidebar-item-btn > .fi-icon {
        color: var(--admin-side-icon);
    }

    .fi-sidebar-item-label {
        color: inherit;
    }

    .fi-sidebar-item-has-url > .fi-sidebar-item-btn:hover,
    .fi-sidebar-item-has-url > .fi-sidebar-item-btn:focus-visible {
        background-color: var(--admin-side-hover);
    }

    .fi-sidebar-item-btn[aria-current="page"],
    .fi-sidebar-item-btn[aria-current="page"]:hover {
        background-color: var(--admin-side-active);
        color: var(--admin-side-on-active);
    }

    .fi-sidebar-item-btn[aria-current="page"] > .fi-icon,
    .fi-sidebar-item-btn[aria-current="page"] .fi-sidebar-item-label {
        color: var(--admin-side-on-active);
    }

    /* Filament ships none (sidebar.css outline-hidden) — add a real ring. */
    .fi-sidebar-item-btn:focus-visible {
        outline: 2px solid var(--admin-side-focus);
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: no-preference) {
        .fi-sidebar-item-btn,
        .admin-locale-seg {
            transition: background-color 150ms ease, color 150ms ease;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .fi-sidebar-item-btn {
            transition: none;
        }
    }

    /* ≥44px touch target without changing the visual box. */
    @media (pointer: coarse) {
        .fi-sidebar-item-btn::after {
            content: "";
            position: absolute;
            inset-block: -4px;
            inset-inline: 0;
        }
    }

    /* Language toggle (topbar, GLOBAL_SEARCH_AFTER). */
    .admin-locale {
        display: inline-flex;
        align-items: center;
        gap: 2px;
        height: 30px;
        padding: 2px;
        background-color: var(--admin-track);
        border: 1px solid var(--admin-line);
        border-radius: 8px;
    }

    .admin-locale-seg {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 44px;
        height: 26px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1;
        color: var(--admin-muted);
        text-decoration: none;
    }

    .admin-locale-seg::after {
        content: "";
        position: absolute;
        inset-block: -9px;
        inset-inline: 0;
    }

    .admin-locale-seg:hover {
        background-color: var(--admin-hover-bg);
    }

    .admin-locale-seg[aria-current="true"] {
        background-color: var(--admin-active-bg);
        color: var(--admin-active-fg);
    }

    .admin-locale-seg:focus-visible {
        outline: 2px solid var(--admin-focus);
        outline-offset: 2px;
    }

    /* Welcome card — template .welcome-card: accent @15%/5% gradient,
       @20% border, card radius + shadow-sm. Text pairs measured against the
       darkest gradient corner (#d0dbf4): 13.78 / 5.58 / 5.58 ✓. */
    .admin-band {
        padding: 1.5rem;
        border: 1px solid rgba(29, 78, 216, 0.2);
        border-radius: var(--admin-card-radius);
        background: linear-gradient(135deg, rgba(29, 78, 216, 0.15), rgba(29, 78, 216, 0.05));
        box-shadow: var(--admin-card-shadow);
    }

    .dark .admin-band {
        border-color: rgba(96, 165, 250, 0.2);
        background: linear-gradient(135deg, rgba(96, 165, 250, 0.15), rgba(96, 165, 250, 0.05));
    }

    /* Uppercase breaks Arabic letter joining — scope it to Arabic (dir stays
       ltr now, so lang is the only signal that distinguishes the locale). */
    .admin-welcome-eyebrow {
        margin: 0;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--admin-band-muted);
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }

    html[lang="ar"] .admin-welcome-eyebrow {
        text-transform: none;
        letter-spacing: 0;
    }

    .admin-band-name {
        margin: 4px 0;
        font-size: 1.5rem;
        font-weight: 600;
        line-height: 1.3;
        color: var(--admin-heading);
    }

    .admin-band-tagline {
        margin: 0;
        font-size: 1rem;
        color: var(--admin-band-muted);
    }

    /* Stat cards — template .card: 6px radius + 1px border + shadow-sm,
       replacing Filament's rounded-xl + ring. */
    .fi-wi-stats-overview-stat {
        background-color: var(--admin-card-bg);
        border: 1px solid var(--admin-card-line);
        border-radius: var(--admin-card-radius);
        box-shadow: var(--admin-card-shadow);
    }

    .dark .fi-wi-stats-overview-stat {
        background-color: var(--admin-card-bg);
        border-color: var(--admin-card-line);
        box-shadow: var(--admin-card-shadow);
    }

    /* Label row: label left, 40px icon tile right (template .stat-card-header). */
    .fi-wi-stats-overview-stat-label-ctn {
        flex-direction: row-reverse;
        justify-content: space-between;
    }

    .fi-wi-stats-overview-stat-label {
        font-size: 0.8125rem;
        font-weight: 500;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        color: var(--admin-subtle);
    }

    html[lang="ar"] .fi-wi-stats-overview-stat-label {
        text-transform: none;
        letter-spacing: 0;
    }

    .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 40px;
        height: 40px;
        border-radius: 0.25rem;
    }

    .fi-wi-stats-overview-stat-label-ctn > .fi-icon > svg {
        width: 1.125rem;
        height: 1.125rem;
    }

    /* Value: template .stat-card-value 28px/700. */
    .fi-wi-stats-overview-stat-value {
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: 0;
        color: var(--admin-heading);
    }

    /* Description: token colour; icon fix — Filament default gray-400 = 2.48 ✗. */
    .fi-wi-stats-overview-stat-description {
        color: var(--admin-subtle);
    }

    .fi-wi-stats-overview-stat-description > .fi-icon {
        color: var(--admin-subtle);
    }

    /* Icon-tile tints (spec §1.4) — 700-on-50 solid, 400@10% in dark;
       every pair ≥4.5. Tints are decorative; label text is authoritative. */
    .admin-stat-tint-primary .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: #eff6ff;
        color: #1d4ed8;
    }

    .admin-stat-tint-warning .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: #fffbeb;
        color: #bb4d00;
    }

    .admin-stat-tint-success .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: #f0fdf4;
        color: #008236;
    }

    .admin-stat-tint-danger .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: #fef2f2;
        color: #c10007;
    }

    .dark .admin-stat-tint-primary .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: rgba(96, 165, 250, 0.1);
        color: #60a5fa;
    }

    .dark .admin-stat-tint-warning .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: rgba(251, 191, 36, 0.1);
        color: #ffb900;
    }

    .dark .admin-stat-tint-success .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: rgba(74, 222, 128, 0.1);
        color: #05df72;
    }

    .dark .admin-stat-tint-danger .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
        background-color: rgba(248, 113, 113, 0.1);
        color: #ff6467;
    }

    /* Template card-lift on stat cards — motion-gated. */
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .fi-wi-stats-overview-stat {
            transition: transform 150ms ease, box-shadow 150ms ease;
        }

        .fi-wi-stats-overview-stat:hover {
            transform: translateY(-4px);
            box-shadow: var(--admin-card-shadow-lg);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .fi-wi-stats-overview-stat {
            transition: none;
        }
    }

    /* Tables — template card treatment (6px + border + shadow-sm). */
    .fi-ta-ctn {
        background-color: var(--admin-card-bg);
        border: 1px solid var(--admin-card-line);
        border-radius: var(--admin-card-radius);
        box-shadow: var(--admin-card-shadow);
    }

    .dark .fi-ta-ctn {
        background-color: var(--admin-card-bg);
        border-color: var(--admin-card-line);
        box-shadow: var(--admin-card-shadow);
    }

    .fi-ta-header {
        border-color: var(--admin-card-line);
    }

    .fi-ta-header-heading {
        color: var(--admin-heading);
    }

    /* Header cells → template orders-table th: 12px/500/uppercase, 8/16,
       header band. Unlayered beats BOTH compiled padding layers. */
    .fi-ta-header-cell {
        padding: 0.5rem 1rem;
        background-color: var(--admin-th-bg);
        color: var(--admin-th-fg);
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--admin-card-line);
    }

    html[lang="ar"] .fi-ta-header-cell {
        text-transform: none;
        letter-spacing: 0;
    }

    /* Sort icon fix — Filament default gray-400 ≈ 2.49 ✗. */
    .fi-ta-header-cell .fi-icon {
        color: var(--admin-th-fg);
    }

    .fi-ta-table > thead {
        border-color: var(--admin-card-line);
    }

    .fi-ta-table > tbody > .fi-ta-row {
        border-color: var(--admin-row-line);
    }

    @media (hover: hover) {
        .fi-ta-table > tbody > .fi-ta-row:hover {
            background-color: var(--admin-row-hover);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .fi-ta-table > tbody > .fi-ta-row {
            transition: none;
        }
    }

    /* Density: template orders-table 8/16. Cell edge insets zeroed so the
       content wrappers alone set the rhythm → uniform 16px gutters. */
    .fi-ta-cell {
        padding: 0;
    }

    .fi-ta-text:not(.fi-inline),
    .fi-ta-image:not(.fi-inline) {
        padding: 0.5rem 1rem;
    }

    .fi-ta-cell:has(.fi-ta-actions) {
        padding: 0.5rem 1rem;
    }

    /* Selection (checkbox) cells have no text/image wrapper — restore the
       same 16px gutters so the tick boxes don't touch the table edge. */
    .fi-ta-selection-cell,
    .fi-ta-group-selection-cell {
        padding: 0.5rem 1rem;
    }

    /* Prices/counts keep LTR order inside an RTL page. */
    .admin-num {
        direction: ltr;
        unicode-bidi: isolate;
    }
</style>
