import { Component, lazy, Suspense, useEffect, useRef } from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { BrowserRouter, Link, Route, Routes, useLocation } from 'react-router-dom';
import { Header } from './components/Header';
import { Footer } from './components/Footer';
import { useI18n } from './lib/i18n';
import { usePageTitle } from './lib/usePageTitle';
import { Home } from './pages/Home';

// Home stays eager (the landing route); the rest load on navigation so the
// initial bundle carries only what the first paint needs.
const Listings = lazy(() => import('./pages/Listings').then((m) => ({ default: m.Listings })));
const PropertyDetail = lazy(() =>
  import('./pages/PropertyDetail').then((m) => ({ default: m.PropertyDetail })),
);
const Contact = lazy(() => import('./pages/Contact').then((m) => ({ default: m.Contact })));
const Entrust = lazy(() => import('./pages/Entrust').then((m) => ({ default: m.Entrust })));
const PropertyRequest = lazy(() =>
  import('./pages/PropertyRequest').then((m) => ({ default: m.PropertyRequest })),
);

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
    },
  },
});

/** The crash UI is a function component so it can follow the active language. */
function ErrorFallback() {
  const { t } = useI18n();

  return (
    <div className="mx-auto max-w-6xl px-4 py-24 text-center">
      <h1 className="page-title">{t('error.unexpected')}</h1>
      <p className="lede mt-3">{t('error.reloadPrompt')}</p>
      <button
        type="button"
        className="btn-secondary mt-6"
        onClick={() => window.location.reload()}
      >
        {t('error.reload')}
      </button>
    </div>
  );
}

/** Last line of defence: a render crash must not blank the whole app. */
class ErrorBoundary extends Component {
  state = { error: null };

  static getDerivedStateFromError(error) {
    return { error };
  }

  componentDidCatch(error, info) {
    console.error('Uncaught render error:', error, info);
  }

  render() {
    if (this.state.error) {
      return <ErrorFallback />;
    }

    return this.props.children;
  }
}

function NotFound() {
  const { t } = useI18n();
  usePageTitle(t('page.notFound'));

  return (
    <div className="mx-auto max-w-6xl px-4 py-24 text-center">
      <p className="text-5xl" aria-hidden="true">🧭</p>
      <h1 className="mt-4 page-title">{t('page.notFound')}</h1>
      <Link to="/" className="btn-secondary mt-6">
        {t('error.backHome')}
      </Link>
    </div>
  );
}

/** Owns the skip link so App itself never subscribes to the language store. */
function SkipLink() {
  const { t } = useI18n();

  return (
    <a
      href="#main"
      className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:start-2 focus:z-50 focus:rounded-lg focus:bg-accent-solid focus:px-4 focus:py-2 focus:text-on-accent"
    >
      {t('a11y.skipToContent')}
    </a>
  );
}

/** Suspense fallback for lazily-loaded routes; subscribes so App stays clean. */
function RouteFallback() {
  const { t } = useI18n();

  return <p className="mx-auto max-w-6xl px-4 py-16 text-ink-muted">{t('common.loading')}</p>;
}

/** SPA navigation must not drop focus to document.body (WCAG 2.4.3). */
function RouteFocus() {
  const { pathname } = useLocation();
  const firstRender = useRef(true);

  useEffect(() => {
    if (firstRender.current) {
      firstRender.current = false;

      return;
    }

    window.scrollTo(0, 0);
    document.getElementById('main')?.focus();
  }, [pathname]);

  return null;
}

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <BrowserRouter>
        <RouteFocus />
        <div className="flex min-h-screen flex-col">
          <SkipLink />
          <Header />
          {/* No outline-none: the global :focus-visible rule must survive here
              so keyboard route-changes and the skip link show where focus
              landed (WCAG 2.4.7, 2026-10-15 audit #3). Browsers suppress
              :focus-visible after pointer interaction, so mouse navigation
              stays visually quiet. */}
          <main id="main" tabIndex={-1} className="flex-1">
            <ErrorBoundary>
              <Suspense fallback={<RouteFallback />}>
                <Routes>
                  <Route path="/" element={<Home />} />
                  <Route path="/properties" element={<Listings />} />
                  <Route path="/properties/:slug" element={<PropertyDetail />} />
                  <Route path="/contact" element={<Contact />} />
                  <Route path="/entrust" element={<Entrust />} />
                  <Route path="/request" element={<PropertyRequest />} />
                  <Route path="*" element={<NotFound />} />
                </Routes>
              </Suspense>
            </ErrorBoundary>
          </main>
          <Footer />
        </div>
      </BrowserRouter>
    </QueryClientProvider>
  );
}