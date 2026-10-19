import { Link } from 'react-router-dom';
import { MapPin, Ruler, BedDouble, Bath } from 'lucide-react';
import { formatPrice, formatArea, CURRENCY } from '../lib/format';
import { localized, useI18n } from '../lib/i18n';
import { locationChain } from '../lib/location';
import { srcSetFor } from '../lib/image';

export function PropertyCard({ property }) {
  const { t } = useI18n();
  const area = formatArea(property.size);

  // Full DLS chain: site governorate/directorate, then the cadastral
  // district → village → basin → neighborhood the admin form saves.
  const location = locationChain(property).join(' — ');

  return (
    <article className="card card-hover group overflow-hidden">
      <Link to={`/properties/${property.slug}`} className="block focus-visible:outline-offset-[-3px]">
        <div className="relative aspect-[4/3] overflow-hidden bg-surface-2">
          {property.image ? (
            <img
              src={property.image}
              srcSet={srcSetFor(property.image, property.image_variants)}
              sizes="(min-width:1024px) 357px, (min-width:640px) 50vw, 100vw"
              alt={localized(property.title, property.title_en)}
              loading="lazy"
              className="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
          ) : (
            <div className="flex h-full items-center justify-center text-4xl" aria-hidden="true">
              🏞️
            </div>
          )}
          {property.is_featured && (
            <span className="absolute top-2 start-2 rounded-full bg-accent-solid px-2.5 py-1 text-xs font-semibold text-on-accent">
              {t('card.featured')}
            </span>
          )}
        </div>

        <div className="p-4">
          <h3 className="line-clamp-1 text-base font-bold text-ink">{localized(property.title, property.title_en)}</h3>

          <p className="mt-1 flex items-center gap-1.5 text-sm text-ink-muted">
            <MapPin aria-hidden="true" className="h-4 w-4 shrink-0" />
            <span className="line-clamp-1">{location || t('common.jordan')}</span>
          </p>

          <dl className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-muted">
            <div className="flex items-center gap-1">
              <dt className="sr-only">{t('label.area')}</dt>
              <Ruler aria-hidden="true" className="h-4 w-4" />
              <dd>
                <span className="num">{area.text}</span> {area.unit}
              </dd>
            </div>
            {property.bedrooms !== null && (
              <div className="flex items-center gap-1">
                <dt className="sr-only">{t('label.bedrooms')}</dt>
                <BedDouble aria-hidden="true" className="h-4 w-4" />
                <dd className="num">{property.bedrooms}</dd>
              </div>
            )}
            {property.bathrooms !== null && (
              <div className="flex items-center gap-1">
                <dt className="sr-only">{t('label.bathrooms')}</dt>
                <Bath aria-hidden="true" className="h-4 w-4" />
                <dd className="num">{property.bathrooms}</dd>
              </div>
            )}
          </dl>

          <p className="mt-3 text-lg font-bold text-accent">
            <span className="num">{formatPrice(property.price)}</span> {CURRENCY()}
          </p>
        </div>
      </Link>
    </article>
  );
}
