import { useRef } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useProperties } from '../lib/queries';
import { toSearchParams } from '../lib/api';
import { useI18n } from '../lib/i18n';
import { usePageTitle } from '../lib/usePageTitle';
import { FilterBar } from '../components/FilterBar';
import { PropertyCard } from '../components/PropertyCard';
import { Pagination } from '../components/Pagination';

function intParam(value) {
  if (value === null || value === '') {
    return undefined;
  }

  const parsed = Number.parseInt(value, 10);

  return Number.isFinite(parsed) ? parsed : undefined;
}

export function Listings() {
  const { t } = useI18n();
  usePageTitle(t('page.listings'));
  const [searchParams, setSearchParams] = useSearchParams();

  const filters = {
    search: searchParams.get('search') ?? undefined,
    governorate_id: intParam(searchParams.get('governorate_id')),
    dls_district: searchParams.get('dls_district') ?? undefined,
    village_code: intParam(searchParams.get('village_code')),
    basin_number: intParam(searchParams.get('basin_number')),
    property_type_id: searchParams
      .getAll('property_type_id')
      .map(Number)
      .filter((n) => Number.isFinite(n)),
    min_price: intParam(searchParams.get('min_price')),
    max_price: intParam(searchParams.get('max_price')),
    min_size: intParam(searchParams.get('min_size')),
    max_size: intParam(searchParams.get('max_size')),
    sort: searchParams.get('sort') ?? 'newest',
    page: intParam(searchParams.get('page')) ?? 1,
  };

  function apply(next) {
    const params = toSearchParams(next);

    // Only the default page is dropped; a filter legitimately equal to 1
    // (e.g. governorate_id=1) must survive.
    if (next.page === 1) {
      params.delete('page');
    }

    setSearchParams(params, { replace: true });
  }

  // Pagination lands on the top of the results section, not the page top.
  // scroll-mt-24 clears the sticky header (64px) with a little breathing room.
  const resultsRef = useRef(null);

  function goToPage(page) {
    apply({ ...filters, page });
    resultsRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  const { data, isLoading, isError, isFetching } = useProperties(filters);

  // A URL like ?page=999 can outlive the result set (deleted listings, or a
  // stale link). Clamp back to the last real page instead of a dead end.
  const outOfRange =
    data !== undefined && data.meta.last_page > 0 && data.meta.current_page > data.meta.last_page;

  return (
    <div className="mx-auto max-w-6xl px-4 py-8">
      <h1 className="page-title mb-6">{t('page.listings')}</h1>

      <FilterBar filters={filters} onChange={apply} />

      <div ref={resultsRef} className="mt-6 scroll-mt-24">
        {isLoading && <p className="state-text">{t('common.loading')}</p>}

        {isError && (
          <p role="alert" className="banner-error">
            {t('listings.error')}
          </p>
        )}

        {outOfRange && (
          <div className="state-card">
            <p className="state-title">{t('page.notFound')}</p>
            <p className="state-text">{t('listings.outOfRange')}</p>
            <button
              type="button"
              className="btn mt-2"
              onClick={() => goToPage(data.meta.last_page)}
            >
              {t('listings.goToPage', { page: data.meta.last_page })}
            </button>
          </div>
        )}

        {data && !outOfRange && data.meta.total === 0 && (
          <div className="state-card">
            <p className="state-title">{t('listings.noResults')}</p>
            <p className="state-text">{t('listings.tryBroaden')}</p>
          </div>
        )}

        {data && !outOfRange && data.meta.total > 0 && (
          <>
            <h2 className="mb-4 text-sm text-ink-muted" aria-live="polite">
              <span className="num">{data.meta.total}</span> {t('listings.results')}
              {isFetching && <span className="ms-2 text-accent">{t('listings.updating')}</span>}
            </h2>

            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {data.data.map((property) => (
                <PropertyCard key={property.id} property={property} />
              ))}
            </div>

            <Pagination meta={data.meta} onPage={goToPage} />
          </>
        )}
      </div>
    </div>
  );
}