import { useEffect, useRef, useState } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { Menu, X, Sun, Moon } from 'lucide-react';
import { useI18n } from '../lib/i18n';
import { useTheme } from '../lib/theme';

// Labels are keys, resolved inside render so they follow the active language.
const NAV_ITEMS = [
  { to: '/', labelKey: 'nav.home', end: true },
  { to: '/properties', labelKey: 'nav.properties', end: false },
  { to: '/entrust', labelKey: 'nav.listLand', end: false },
  { to: '/request', labelKey: 'nav.request', end: false },
  { to: '/contact', labelKey: 'nav.contact', end: false },
];

export function Header() {
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const { lang, setLang, t } = useI18n();
  const { theme, toggleTheme } = useTheme();
  const headerRef = useRef(null);

  // Clicking away closes the mobile menu. Choosing a nav option already
  // closes it (each link's onClick); this covers taps on page content,
  // the backdrop, or anywhere outside the header. Only listens while open.
  useEffect(() => {
    if (!open) return;
    function onPointerDown(e) {
      if (headerRef.current && !headerRef.current.contains(e.target)) {
        setOpen(false);
      }
    }
    document.addEventListener('pointerdown', onPointerDown);
    return () => document.removeEventListener('pointerdown', onPointerDown);
  }, [open]);

  // The header reads as glass over the hero and gains definition (border +
  // shadow) as soon as the page moves under it.
  useEffect(() => {
    function onScroll() {
      const next = window.scrollY > 4;
      setScrolled((prev) => (prev === next ? prev : next));
    }

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  return (
    <header
      ref={headerRef}
      className={`sticky top-0 z-40 border-b border-line bg-canvas/80 backdrop-blur-md transition-shadow duration-200 ${
        scrolled ? 'header-scrolled' : ''
      }`}
    >
      {/* min-h + min-w-0: the full company name wraps on narrow screens
          instead of overflowing the fixed-height row.
          dir="rtl": the logo and the language/theme/menu toggles keep one
          fixed physical position in both languages — logo at the right edge,
          toggles at the left — so they never jump sides when the language
          switches. Only the nav follows the language: its own dir is set from
          `lang` below, so the tabs read right-to-left in Arabic and
          left-to-right in English. */}
      <div dir="rtl" className="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-3 px-4">
        <Link to="/" className="flex min-w-0 items-center gap-2 text-lg font-bold text-accent">
          {/* Decorative: the site name below is the link's accessible name. */}
          <img src="/logo.png" alt="" width={32} height={32} className="h-8 w-auto shrink-0" />
          {/* min-w-0 + break-words: without both, the longest word of either
              language overflows the ~70px text box at the 320px floor and
              paints over the language toggle. */}
          {/* sr-only below sm: phones show the logo alone in the bar, but
              the link keeps its accessible name at every width (the span is
              where that name comes from — display:none would leave an
              empty link). */}
          <span className="min-w-0 break-words sr-only sm:not-sr-only">{t('site.name')}</span>
        </Link>

        {/* lg, not md: at 768–1023 the row (logo + 5 links + 192px toggles)
            is ~200px over budget and the labels wrap inside the 64px bar.
            Below lg the hamburger takes over.
            dir follows the language (not the row's forced rtl), so the tabs
            read right-to-left in Arabic and left-to-right in English while the
            logo and toggles stay put. */}
        <nav
          dir={lang === 'ar' ? 'rtl' : 'ltr'}
          aria-label={t('nav.primary')}
          className="hidden items-center gap-1 lg:flex"
        >
          {NAV_ITEMS.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              className={({ isActive }) =>
                isActive ? 'nav-link nav-link-active' : 'nav-link'
              }
            >
              {t(item.labelKey)}
            </NavLink>
          ))}
        </nav>

        {/* Language + theme toggles live outside the collapsible menu:
            always visible. */}
        <div className="flex items-center gap-1">
          <button
            type="button"
            className="icon-btn min-h-11 w-24 text-sm font-medium"
            aria-label={lang === 'ar' ? t('lang.switchToEn') : t('lang.switchToAr')}
            onClick={() => setLang(lang === 'ar' ? 'en' : 'ar')}
          >
            {lang === 'ar' ? (
              <span lang="en">{t('lang.nameEnglish')}</span>
            ) : (
              <span lang="ar">{t('lang.nameArabic')}</span>
            )}
          </button>

          <button
            type="button"
            className="icon-btn"
            aria-label={t('theme.label')}
            aria-pressed={theme === 'dark'}
            onClick={toggleTheme}
          >
            {theme === 'dark' ? (
              <Sun aria-hidden="true" />
            ) : (
              <Moon aria-hidden="true" />
            )}
          </button>

          <button
            type="button"
            className="icon-btn lg:hidden"
            aria-expanded={open}
            aria-controls="mobile-nav"
            aria-label={open ? t('nav.closeMenu') : t('nav.openMenu')}
            onClick={() => setOpen((v) => !v)}
          >
            {open ? <X aria-hidden="true" /> : <Menu aria-hidden="true" />}
          </button>
        </div>
      </div>

      {/* Always in the DOM so aria-controls never dangles; hidden when closed. */}
      <nav
        id="mobile-nav"
        aria-label={t('nav.primary')}
        className={`border-t border-line bg-canvas/95 backdrop-blur-md px-4 py-2 lg:hidden ${
          open ? '' : 'hidden'
        }`}
      >
        {NAV_ITEMS.map((item) => (
          <NavLink
            key={item.to}
            to={item.to}
            end={item.end}
            onClick={() => setOpen(false)}
            className={({ isActive }) =>
              isActive ? 'nav-link nav-link-active block py-3' : 'nav-link block py-3'
            }
          >
            {t(item.labelKey)}
          </NavLink>
        ))}
      </nav>
    </header>
  );
}
