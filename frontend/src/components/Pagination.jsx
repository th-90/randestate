import { useI18n } from '../lib/i18n';
import { directionalIcons } from '../lib/direction';

/**
 * RTL-aware pagination: under RTL "next" is the left arrow and "previous" the
 * right (unchanged); LTR mirrors it. Chevron choice follows the current dir.
 */
export function Pagination({ meta, onPage }) {
  const { lang, t } = useI18n();

  if (meta.last_page <= 1) {
    return null;
  }

  const { PrevIcon, NextIcon } = directionalIcons(lang);

  // Window the page list so a large result set does not render one button per
  // page: current ±2, plus first and last, with an ellipsis for each gap.
  const windowed = new Set([
    1,
    meta.last_page,
    meta.current_page - 2,
    meta.current_page - 1,
    meta.current_page,
    meta.current_page + 1,
    meta.current_page + 2,
  ]);
  const pages = [];
  let previous = 0;
  for (const page of [...windowed]
    .filter((p) => p >= 1 && p <= meta.last_page)
    .sort((a, b) => a - b)) {
    if (page - previous > 1) {
      pages.push('…');
    }
    pages.push(page);
    previous = page;
  }

  return (
    <nav
      aria-label={t('a11y.pagination')}
      className="mt-8 flex flex-wrap items-center justify-center gap-1"
    >
      <button
        type="button"
        className="btn-secondary min-h-11 px-3 py-2"
        disabled={meta.current_page === 1}
        onClick={() => onPage(meta.current_page - 1)}
        aria-label={t('a11y.prevPage')}
      >
        <PrevIcon aria-hidden="true" className="h-4 w-4" />
      </button>

      {pages.map((page, i) =>
        page === '…' ? (
          <span key={`gap-${i}`} className="px-2 text-ink-muted" aria-hidden="true">
            …
          </span>
        ) : (
          <button
            key={page}
            type="button"
            className={`min-h-11 min-w-11 rounded-lg px-3.5 py-2 text-sm font-medium ${
              page === meta.current_page
                ? 'bg-accent-solid text-on-accent'
                : 'text-ink-muted hover:bg-accent/10 hover:text-accent-hover'
            }`}
            aria-current={page === meta.current_page ? 'page' : undefined}
            onClick={() => onPage(page)}
          >
            <span className="num">{page}</span>
          </button>
        ),
      )}

      <button
        type="button"
        className="btn-secondary min-h-11 px-3 py-2"
        disabled={meta.current_page === meta.last_page}
        onClick={() => onPage(meta.current_page + 1)}
        aria-label={t('a11y.nextPage')}
      >
        <NextIcon aria-hidden="true" className="h-4 w-4" />
      </button>
    </nav>
  );
}
