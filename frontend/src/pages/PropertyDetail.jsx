import { useEffect } from 'react';
import { Link, useParams } from 'react-router-dom';
import { MapPin, Ruler, Eye, CalendarDays } from 'lucide-react';
import { useProperty } from '../lib/queries';
import { api } from '../lib/api';
import { localName, localized, useI18n } from '../lib/i18n';
import { usePageTitle } from '../lib/usePageTitle';
import { directionalIcons } from '../lib/direction';
import { collapseConsecutive } from '../lib/location';
import { Gallery } from '../components/Gallery';
import { formatPrice, formatArea, formatViews, formatDate, CURRENCY } from '../lib/format';

// Report a view once per slug per session. The counter is a POST now, so a
// GET (cacheable, retryable) never mutates state; this Set keeps the POST
// from firing on every mount (StrictMode double-mounts in dev).
const reportedViews = new Set();

export function PropertyDetail() {
  const { slug = '' } = useParams();
  const { t, lang } = useI18n();
  const { data: property, isLoading, isError } = useProperty(slug);

  usePageTitle(localized(property?.title, property?.title_en) ?? t('detail.heading'));

  useEffect(() => {
    if (!property || reportedViews.has(property.slug)) {
      return;
    }

    reportedViews.add(property.slug);
    // Best-effort: a failed report must not break the page, and the counter
    // is approximate by design.
    api.recordView(property.slug).catch(() => {});
  }, [property]);

  const { BackIcon } = directionalIcons(lang);

  if (isLoading) {
    return <p className="mx-auto max-w-6xl px-4 py-16 text-ink-muted">{t('common.loading')}</p>;
  }

  if (isError || !property) {
    return (
      <div className="mx-auto max-w-6xl px-4 py-16">
        <div className="state-card">
          <p className="state-title">{t('detail.unavailable')}</p>
          <Link to="/properties" className="btn mt-2">
            <BackIcon aria-hidden="true" className="h-4 w-4" />
            {t('detail.backToListings')}
          </Link>
        </div>
      </div>
    );
  }

  // The sidebar shows only the governorate; the cadastral chain lives in the
  // Land details tiles below, in the order: governorate → district → village →
  // basin → plot number → area.
  const governorate = localName(property.governorate);
  const area = formatArea(property.size);

  const details = collapseConsecutive(
    [
      { icon: MapPin, label: t('label.governorate'), value: governorate },
      { icon: MapPin, label: t('label.district'), value: localized(property.dls_district, property.dls_district_en) },
      { icon: MapPin, label: t('label.village'), value: localized(property.village, property.village_en) },
      { icon: MapPin, label: t('label.basin'), value: localized(property.basin, property.basin_en) },
      ...(property.plot_number ? [{ icon: MapPin, label: t('label.plotNumber'), value: property.plot_number, unit: null }] : []),
      { icon: Ruler, label: t('label.area'), value: area.text, unit: area.unit },
    ].filter((tile) => tile.value),
    (tile) => tile.value,
  );

  return (
    <div className="mx-auto max-w-6xl px-4 py-8">
      <nav aria-label={t('a11y.breadcrumb')} className="mb-4 text-sm text-ink-muted">
        <Link to="/" className="hover:text-accent-hover">{t('nav.home')}</Link>
        <span aria-hidden="true"> / </span>
        <Link to="/properties" className="hover:text-accent-hover">{t('page.listings')}</Link>
        <span aria-hidden="true"> / </span>
        <span className="text-ink">{localized(property.title, property.title_en)}</span>
      </nav>

      {/* The property title is the page's subject; give it the h1 the
          heading structure needs without changing the visual design. */}
      <h1 className="sr-only">{localized(property.title, property.title_en)}</h1>

      <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
        <div>
          <Gallery
            cover={property.image}
            images={property.images}
            image_variants={property.image_variants}
            alt={property.title}
          />

          <div className="mt-6">
            <h2 className="heading-3">{t('detail.heading')}</h2>
            <dl className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
              {details.map(({ icon: Icon, label, value, unit }) => (
                <div key={label} className="card flex items-center gap-2 p-3">
                  <Icon aria-hidden="true" className="h-5 w-5 shrink-0 text-accent" />
                  <div>
                    <dt className="text-xs text-ink-muted">{label}</dt>
                    <dd className="text-sm font-semibold text-ink">
                      <span className="num">{value}</span>
                      {unit ? ` ${unit}` : ''}
                    </dd>
                  </div>
                </div>
              ))}
            </dl>
          </div>

          {property.description && (
            <div className="mt-6">
              <h2 className="heading-3">{t('detail.description')}</h2>
              {/* break-words: a URL or digit run with no spaces would
                  otherwise set min-content and force horizontal scroll. */}
              <p className="mt-3 break-words whitespace-pre-line leading-relaxed text-ink-muted">
                {localized(property.description, property.description_en)}
              </p>
            </div>
          )}
        </div>

        <aside className="space-y-4 lg:sticky lg:top-24 lg:self-start">
          <div className="card p-5">
            <p className="text-2xl font-extrabold text-accent">
              <span className="num">{formatPrice(property.price)}</span> {CURRENCY()}
            </p>

            <p className="mt-2 flex items-center gap-1.5 text-sm text-ink-muted">
              <MapPin aria-hidden="true" className="h-4 w-4 shrink-0" />
              {governorate || t('common.jordan')}
            </p>

            {property.property_type && (
              <p className="mt-1 text-sm text-ink-muted">{t('detail.type')} {localName(property.property_type)}</p>
            )}

            <dl className="mt-4 space-y-1.5 border-t border-line pt-4 text-sm text-ink-muted">
              <div className="flex items-center justify-between">
                <dt className="flex items-center gap-1.5">
                  <Eye aria-hidden="true" className="h-4 w-4" />
                  {t('detail.views')}
                </dt>
                <dd className="num">{formatViews(property.views_count)}</dd>
              </div>
              <div className="flex items-center justify-between">
                <dt className="flex items-center gap-1.5">
                  <CalendarDays aria-hidden="true" className="h-4 w-4" />
                  {t('detail.published')}
                </dt>
                <dd>{formatDate(property.created_at)}</dd>
              </div>
            </dl>
          </div>

          <div className="card p-5">
            <h2 className="font-bold text-ink">{t('detail.interested')}</h2>
            <p className="mt-1 text-sm text-ink-muted">
              {t('detail.contactCta')}
            </p>
            <Link to="/contact" className="btn mt-4 w-full">
              {t('detail.contact')}
            </Link>
          </div>

          {/* Map only renders when the admin entered exact coordinates. */}
          {property.latitude != null && property.longitude != null && (
            <div className="card p-5">
              <h2 className="font-bold text-ink">{t('detail.map')}</h2>
              <div className="mt-3 overflow-hidden rounded-lg border border-line">
                <iframe
                  title={t('detail.map')}
                  src={`https://maps.google.com/maps?q=${property.latitude},${property.longitude}&z=15&output=embed`}
                  className="h-56 w-full"
                  loading="lazy"
                  referrerPolicy="no-referrer-when-downgrade"
                  allowFullScreen
                />
              </div>
              <a
                href={`https://www.google.com/maps?q=${property.latitude},${property.longitude}`}
                target="_blank"
                rel="noopener noreferrer"
                className="btn mt-3 w-full"
              >
                <MapPin aria-hidden="true" className="h-4 w-4" />
                {t('detail.openInMaps')}
              </a>
            </div>
          )}
        </aside>
      </div>
    </div>
  );
}