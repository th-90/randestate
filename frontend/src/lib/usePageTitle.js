import { useEffect } from 'react';
import { useI18n } from './i18n';

/**
 * Sets a per-route document title (WCAG 2.4.2). The site name is localized,
 * and the effect re-runs when the language toggles because both the composed
 * title (pages pass t(...) into it) and lang are dependencies.
 */
export function usePageTitle(title) {
  const { t, lang } = useI18n();
  const full = `${title} — ${t('site.name')}`;

  useEffect(() => {
    document.title = full;
  }, [full, lang]);
}
