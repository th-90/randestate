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

    /* Arabic reads right-to-left. The panel's `dir` stays ltr (see
       lang/vendor/filament-panels/ar/layout.php), so `lang` is the signal. */
    html[lang="ar"] .admin-band,
    html[lang="ar"] .admin-band-name,
    html[lang="ar"] .admin-band-tagline,
    html[lang="ar"] .admin-welcome-eyebrow {
        text-align: right;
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

    /* Arabic: text right-aligned, and the icon tile moves to the left so the
       label starts at the right edge. `row-reverse` is physical, so it does
       not follow the language on its own. */
    html[lang="ar"] .fi-wi-stats-overview-stat-label-ctn {
        flex-direction: row;
    }

    html[lang="ar"] .fi-wi-stats-overview-stat-label,
    html[lang="ar"] .fi-wi-stats-overview-stat-value,
    html[lang="ar"] .fi-wi-stats-overview-stat-description {
        text-align: right;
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

    /* Unread lead rows — the inbox treatment: tinted row + leading accent
       bar, so a new message reads as new before you reach the actions
       column. Unlayered, so it beats Filament's @layer components row
       background without !important (same trick as the rest of this file).
       Tint is a 3.5% wash: enough to separate the row from its neighbours,
       light enough that the 4.5:1 body text on it is unaffected. */
    .fi-ta-table > tbody > .fi-ta-row.admin-row-unread {
        background-color: rgba(29, 78, 216, 0.035);
    }

    .dark .fi-ta-table > tbody > .fi-ta-row.admin-row-unread {
        background-color: rgba(96, 165, 250, 0.07);
    }

    /* Accent bar on the first cell — the unread marker proper, so the row
       still reads as unread in dark mode and for anyone who cannot
       distinguish the tint. */
    .fi-ta-table > tbody > .fi-ta-row.admin-row-unread > *:first-child {
        box-shadow: inset 3px 0 0 0 var(--admin-active-bg);
    }

    .dark .fi-ta-table > tbody > .fi-ta-row.admin-row-unread > *:first-child {
        box-shadow: inset 3px 0 0 0 #60a5fa;
    }

    /* Hover must still win over the unread tint, or the row looks inert. */
    @media (hover: hover) {
        .fi-ta-table > tbody > .fi-ta-row.admin-row-unread:hover {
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

    /* The notification slide-over opens from the start edge, but Filament
       pins it to the viewport (inset: 0) and stacks it at z-40, above the
       sidebar (z-20). So it landed ON TOP of the sidebar and spilled into the
       content. Three changes, all at `lg` and up:

       1. Offset it by the sidebar width, so it sits beside the sidebar rather
          than over it. `--sidebar-width` is set by Filament's layout, so this
          tracks the real sidebar (20rem) rather than a hardcoded number.
       2. Drop it below the sidebar's z-index, so it slides out from UNDER the
          sidebar edge instead of over it — the sidebar stays fully visible and
          the panel appears to emerge from behind it.
       3. Start it below the topbar, so the panel fits under the navbar instead
          of being tucked behind it. `--topbar-height` is the same variable the
          topbar itself uses (re-pointed to 60px above), so the two stay in
          step.

       Below `lg` the sidebar is an off-canvas drawer, so the panel keeps the
       full width and the default stacking. */
    @media (min-width: 64rem) {
        .fi-modal.fi-modal-slide-over.fi-modal-slide-over-from-start > .fi-modal-window-ctn > .fi-modal-window {
            margin-inline-start: var(--sidebar-width);
            margin-block-start: var(--topbar-height);
            height: calc(100dvh - var(--topbar-height));
        }

        /* Under the sidebar (z-20), over the page content. */
        .fi-modal.fi-modal-slide-over.fi-modal-slide-over-from-start > .fi-modal-window-ctn {
            z-index: 10;
        }

        /* The backdrop must not dim the sidebar the panel now sits beside, nor
           the topbar it now sits below. The overlay is a sibling of the window
           container, not a child. */
        .fi-modal.fi-modal-slide-over.fi-modal-slide-over-from-start > .fi-modal-close-overlay {
            inset-inline-start: var(--sidebar-width);
            inset-block-start: var(--topbar-height);
            z-index: 10;
        }
    }

    /* The bell lives at the top of the nav (above Dashboard), not in the
       sidebar footer. Filament only renders it in the footer, so
       sidebar-notifications.blade.php renders a second instance at
       SIDEBAR_NAV_START and the footer one is hidden here — two live instances
       would both answer the click and the panel would open twice.

       The footer wrapper is `.fi-sidebar-footer > .fi-no-database`; hiding the
       wrapper rather than the button keeps the footer's border-top from
       floating above nothing when the user menu is also absent. */
    .fi-sidebar-footer > .fi-no-database {
        display: none;
    }

    /* With the bell hidden the footer holds nothing but its own border-top,
       which renders as a stray rule across the bottom of the sidebar. Drop the
       whole footer when it has no visible content left. `:not(:has(...))` keeps
       it for the user menu if that is ever moved into the sidebar. */
    .fi-sidebar-footer:not(:has(> :not(.fi-no-database))) {
        display: none;
    }

    /* The nav-start bell sits above the nav groups, so it needs the same
       inline padding as the nav items to line up with them, plus a rule and
       spacing below to separate it from Dashboard. */
    .fi-sidebar-nav > .fi-no-database {
        padding-inline: 0.75rem;
        margin-block-end: 0.75rem;
        padding-block-end: 0.75rem;
        border-block-end: 1px solid color-mix(in oklab, currentColor 10%, transparent);
    }

    /* Pagination is a 3-column grid (previous | per-page | next). On a phone
       the "next" button stretches to fill its 1fr column and overflows the
       viewport — measured 386px wide in a 390px window, right edge at 547.
       Below 40rem, drop the grid and let the controls sit in a wrapping flex
       row, so each button hugs its own content. */
    @media (max-width: 40rem) {
        .fi-pagination {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        /* The buttons are empty <button>s (icon-only, label is sr-only), so
           with `min-width: auto` they stretch to fill the flex line. Pin them
           to their content instead. */
        .fi-pagination > .fi-pagination-previous-btn,
        .fi-pagination > .fi-pagination-next-btn {
            flex: 0 0 auto;
            width: auto;
            min-width: 0;
        }
    }

    /* Stacked-on-mobile tables read as a flat list: rows are transparent with
       only a hairline divider, so a record has no visible boundary and the
       label/value pairs run together. Below 40rem, give each row a card —
       surface, radius, padding, and a gap between cards — and tighten the
       label/value pairing so a record is scannable at a glance.

       Scoped to `max-width: 40rem` so the desktop table is untouched. */
    @media (max-width: 40rem) {
        .fi-ta-table.fi-ta-table-stacked-on-mobile > tbody {
            display: grid;
            gap: 0.5rem;
            padding-block: 0.25rem;
        }

        .fi-ta-table.fi-ta-table-stacked-on-mobile > tbody > .fi-ta-row {
            display: block;
            padding: 0.625rem 0.75rem;
            border: 1px solid var(--admin-card-line);
            border-radius: 0.75rem;
            background-color: var(--admin-card-bg);
            box-shadow: var(--admin-card-shadow);
        }

        /* Each field is one row: label on the start edge, value on the end
           edge, so a card reads as a list of label/value pairs rather than a
           stack of captions. The label and content are siblings inside the
           cell, so the cell itself becomes the flex row. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell:has(.fi-ta-cell-label) {
            display: flex;
            align-items: baseline;
            gap: 0.75rem;
        }

        /* Fixed label column so every value starts at the same x — a ragged
           start edge makes the values hard to scan down. `flex: none` stops the
           label stretching; the value takes the rest. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell-label {
            flex: none;
            inline-size: 7rem;
            padding-block-start: 0;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.01em;
            text-transform: uppercase;
            color: var(--admin-th-fg);
        }

        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell-content {
            flex: 1 1 auto;
            min-inline-size: 0;
            margin-block-start: 0;
            font-size: 0.9375rem;
            line-height: 1.5;
        }

        /* Separate the fields from each other without a rule per cell. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell + .fi-ta-cell {
            margin-block-start: 0.375rem;
        }

        /* The first field is the record's identity — give it weight so the eye
           lands on it first. `:has()` skips the leading selection cell, which
           is `:first-of-type` but carries no content. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell:has(.fi-ta-cell-content):first-of-type .fi-ta-cell-content,
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-selection-cell + .fi-ta-cell .fi-ta-cell-content {
            font-size: 1rem;
            font-weight: 600;
        }

        /* The actions cell sits at the foot of the card; a rule above it keeps
           it from reading as another field. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-cell:has(.fi-ta-actions) {
            margin-block-start: 0.5rem;
            padding-block-start: 0.5rem;
            border-block-start: 1px solid var(--admin-card-line);
        }

        /* Unread keeps its accent bar, now inset to the card's rounded edge. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile > tbody > .fi-ta-row.admin-row-unread {
            border-color: var(--admin-active-bg);
        }

        /* Filament absolutely positions the selection cell at the END edge
           (`absolute end-4`, table.css:84). In an RTL card the end edge is the
           left, so the checkbox sat opposite the right-aligned labels. Move it
           to the START edge, which follows the language: right in Arabic, left
           in English. */
        .fi-ta-table.fi-ta-table-stacked-on-mobile > tbody > .fi-ta-row > .fi-ta-selection-cell {
            inset-inline-end: auto;
            inset-inline-start: 1rem;
        }
    }
</style>

@if (app()->getLocale() === 'ar')
    {{-- Arabic table chrome. The toolbar, search field and pagination sit
         OUTSIDE `.fi-ta-table` (they are siblings under `.fi-ta-ctn`), so the
         table's own `direction` never reaches them — they stayed LTR with the
         search on the left while the cells read right-to-left.

         Applies at every width: these are the table's controls, not the
         stacked-card layout. The panel chrome still stays LTR on purpose
         (lang/vendor/filament-panels/ar/layout.php pins `direction` to ltr so
         the sidebar and topbar never swap sides). --}}
    <style>
        .fi-ta-ctn .fi-ta-header-toolbar,
        .fi-ta-ctn .fi-ta-search-field,
        .fi-ta-ctn .fi-pagination {
            direction: rtl;
        }

        /* The toolbar is `justify-content: space-between`, so flipping its
           direction swaps the search field and the action buttons. */
        .fi-ta-ctn .fi-ta-header-toolbar {
            flex-direction: row;
        }
    </style>

    <style>
        @media (max-width: 40rem) {
            .fi-ta-table.fi-ta-table-stacked-on-mobile {
                direction: rtl;
            }

            /* The widget heading is a sibling of the table, not a descendant,
               so the rule above never reaches it — it stayed left-aligned
               above a right-to-left table. Dashboard only: the resource pages
               have no table heading. */
            .fi-wi-table .fi-ta-header-heading {
                text-align: right;
            }

            /* Numbers, dates and prices keep LTR digit order inside the RTL
               card — otherwise "2026-10-20" and "1,250,000" render reversed.
               `direction: ltr` is deliberately NOT set here: it flips the
               whole cell, so a value like "1 د.أ" puts the number on the left
               and the Arabic unit on the right. `unicode-bidi: isolate` keeps
               the digits in order without changing the cell's direction. */
            .fi-ta-table.fi-ta-table-stacked-on-mobile .admin-num,
            .fi-ta-table.fi-ta-table-stacked-on-mobile .fi-ta-text-item {
                direction: inherit;
                unicode-bidi: isolate;
            }
        }
    </style>
@endif
