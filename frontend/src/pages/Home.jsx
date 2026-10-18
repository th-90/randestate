import { Link } from 'react-router-dom';
import { Search, HandCoins, FileSearch, SearchX, TriangleAlert } from 'lucide-react';
import { useFeaturedProperties } from '../lib/queries';
import { useI18n } from '../lib/i18n';
import { usePageTitle } from '../lib/usePageTitle';
import { directionalIcons } from '../lib/direction';
import { PropertyCard } from '../components/PropertyCard';

export function Home() {
  const { t, lang } = useI18n();
  usePageTitle(t('page.home'));
  const { data: featured, isLoading, isError } = useFeaturedProperties();

  const { ForwardIcon } = directionalIcons(lang);

  return (
    <div>
      <section className="hero">
        {/* Decorative watermark: the transparent logo centred behind the
            company name and behind content via the hero's isolated stacking
            context. Contrast impact checked at 15% over both hero
            backgrounds — negligible. */}
        <img
          src="/logo.png"
          alt=""
          aria-hidden="true"
          className="pointer-events-none absolute top-1/2 left-1/2 z-[-1] size-56 -translate-x-1/2 -translate-y-1/2 opacity-15 md:size-120"
        />
        <div className="relative mx-auto max-w-6xl px-4 py-18 text-center md:py-26">
          <span className="eyebrow">{t('site.tagline')}</span>

          <h1 className="display mt-6">{t('site.name')}</h1>

          <p className="lede mx-auto mt-5 max-w-2xl">{t('home.hero')}</p>

          <div className="mt-9 flex flex-wrap items-center justify-center gap-3">
            <Link to="/properties" className="btn btn-lg">
              <Search aria-hidden="true" className="h-5 w-5" />
              {t('home.browse')}
            </Link>
            <Link to="/entrust" className="btn-secondary btn-lg">
              <HandCoins aria-hidden="true" className="h-5 w-5" />
              {t('home.listForSale')}
            </Link>
            <Link to="/request" className="btn-secondary btn-lg">
              <FileSearch aria-hidden="true" className="h-5 w-5" />
              {t('home.findLand')}
            </Link>
          </div>
        </div>
      </section>

      <section className="mx-auto max-w-6xl px-4 py-14 md:py-16" aria-labelledby="featured-heading">
        <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
          <h2 id="featured-heading" className="section-title">
            {t('home.featuredHeading')}
          </h2>
          <Link to="/properties" className="link-arrow">
            {t('home.viewAll')}
            <ForwardIcon aria-hidden="true" className="h-4 w-4" />
          </Link>
        </div>

        {isLoading && (
          <div className="state-card">
            <p className="state-title">{t('common.loading')}</p>
          </div>
        )}

        {isError && (
          <div className="state-card" role="alert">
            <span className="state-icon">
              <TriangleAlert aria-hidden="true" className="h-6 w-6" />
            </span>
            <p className="state-title">{t('home.featuredError')}</p>
          </div>
        )}

        {featured && featured.length === 0 && (
          <div className="state-card">
            <span className="state-icon">
              <SearchX aria-hidden="true" className="h-6 w-6" />
            </span>
            <p className="state-title">{t('home.noFeatured')}</p>
            <Link to="/properties" className="btn mt-2">
              <Search aria-hidden="true" className="h-4 w-4" />
              {t('home.browse')}
            </Link>
          </div>
        )}

        <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {featured?.map((property) => (
            <PropertyCard key={property.id} property={property} />
          ))}
        </div>
      </section>

      {/* Two ways in: list land, or ask us to find it. Copy is reused from the
          two form pages — no new strings. */}
      <section className="cta-band">
        <div className="mx-auto grid max-w-6xl gap-8 px-4 py-14 md:grid-cols-2 md:py-16">
          <div>
            <h2 className="section-title">{t('page.entrust')}</h2>
            <p className="lede mt-3 max-w-md">{t('entrust.intro')}</p>
            <Link to="/entrust" className="btn-inverse mt-6">
              <HandCoins aria-hidden="true" className="h-5 w-5" />
              {t('nav.listLand')}
            </Link>
          </div>

          <div className="md:border-s md:border-on-accent/25 md:ps-8">
            <h2 className="section-title">{t('page.request')}</h2>
            <p className="lede mt-3 max-w-md">{t('request.intro')}</p>
            <Link to="/request" className="btn-inverse mt-6">
              <FileSearch aria-hidden="true" className="h-5 w-5" />
              {t('request.submit')}
            </Link>
          </div>
        </div>
      </section>
    </div>
  );
}
