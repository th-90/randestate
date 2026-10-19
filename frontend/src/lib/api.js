/**
 * Client for the public API. The contract is verified by the backend suite
 * (tests/Feature/*) and an independent api-designer review; the JSDoc shapes
 * below mirror it exactly.
 *
 * @typedef {Object} PropertyType
 * @property {number} id
 * @property {string} name_ar
 * @property {string} name_en
 *
 * @typedef {Object} Directorate
 * @property {number} id
 * @property {string} name_ar
 * @property {string} name_en
 * @property {number} governorate_id
 *
 * @typedef {Object} Governorate
 * @property {number} id
 * @property {string} name_ar
 * @property {string} name_en
 * @property {Directorate[]} directorates
 *
 * @typedef {Object} Property
 * @property {number} id
 * @property {string} title
 * @property {string|null} title_en
 * @property {string} slug
 * @property {string|null} description
 * @property {string|null} description_en
 * @property {number} price
 * @property {number} size
 * @property {number|null} bedrooms
 * @property {number|null} bathrooms
 * @property {string|null} image
 * @property {string[]} images
 * @property {string|null} village
 * @property {string|null} basin
 * @property {string|null} neighborhood
 * @property {string|null} dls_district
 * @property {string|null} village_en
 * @property {string|null} basin_en
 * @property {string|null} neighborhood_en
 * @property {string|null} dls_district_en
 * @property {string|null} plot_number
 * @property {number|null} latitude
 * @property {number|null} longitude
 * @property {boolean} is_featured
 * @property {number} views_count
 * @property {PropertyType|null} property_type
 * @property {Governorate|null} governorate
 * @property {Directorate|null} directorate
 * @property {string|null} created_at
 *
 * @typedef {Object} PaginationMeta
 * @property {number} current_page
 * @property {number|null} from
 * @property {number} last_page
 * @property {string} path
 * @property {number} per_page
 * @property {number|null} to
 * @property {number} total
 *
 * @typedef {Object} Paginated
 * @property {Array} data
 * @property {{first: string|null, last: string|null, prev: string|null, next: string|null}} links
 * @property {PaginationMeta} meta
 *
 * @typedef {Object<string, string>} SiteSettings
 *
 * @typedef {Object} PropertyFilters
 * @property {string} [search]
 * @property {number} [governorate_id]
 * @property {string} [dls_district]
 * @property {number} [village_code]
 * @property {number} [basin_number]
 * @property {number[]} [property_type_id]
 * @property {number} [min_price]
 * @property {number} [max_price]
 * @property {number} [min_size]
 * @property {number} [max_size]
 * @property {string} [sort]
 * @property {number} [page]
 * @property {number} [per_page]
 *
 * @typedef {Object} DlsDistrict
 * @property {string} district
 * @property {string} district_en
 *
 * @typedef {Object} DlsVillage
 * @property {string} village
 * @property {number} village_code
 * @property {string} village_en
 *
 * @typedef {Object} DlsBasin
 * @property {string} basin
 * @property {number} basin_number
 * @property {string} basin_en
 *
 * @typedef {Object} FilterMeta
 * @property {number} max_price
 * @property {number} max_size
 */

import { getLang } from './i18n';

export class ApiError extends Error {
  constructor(status, message, errors) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }
}

async function request(path, init) {
  const response = await fetch(path, {
    ...init,
    // Merged after ...init so per-call headers (Content-Type on POST) cannot
    // clobber the defaults — every request carries Accept and Accept-Language.
    headers: {
      Accept: 'application/json',
      'Accept-Language': getLang(),
      ...(init?.headers ?? {}),
    },
  });

  if (response.status === 204) {
    return undefined;
  }

  const body = await response.json().catch(() => null);

  if (!response.ok) {
    throw new ApiError(
      response.status,
      body?.message ?? `Request failed (${response.status})`,
      body?.errors,
    );
  }

  return body;
}

/**
 * Laravel wraps every Resource::collection() response in {data: [...]}.
 * Unwrap it so callers receive the array they asked for.
 */
async function unwrap(path) {
  const body = await request(path);

  return body.data;
}

/**
 * Serialize a filter object to URLSearchParams: skips undefined/empty values,
 * repeats array values under one key. Shared by the API client and the
 * listings URL (which is the source of truth for the current filter).
 */
export function toSearchParams(params) {
  const search = new URLSearchParams();

  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === '') {
      continue;
    }
    if (Array.isArray(value)) {
      for (const item of value) {
        search.append(key, String(item));
      }
    } else {
      search.set(key, String(value));
    }
  }

  return search;
}

function queryString(params) {
  const qs = toSearchParams(params).toString();

  return qs ? `?${qs}` : '';
}

export const api = {
  properties(filters = {}) {
    return request(`/api/properties${queryString(filters)}`);
  },

  featuredProperties() {
    return unwrap('/api/properties/featured');
  },

  property(slug) {
    // unwrap, not request: single Laravel resources arrive as {data: {...}},
    // and passing the envelope through makes the detail page render on
    // undefined (cards were fine because the list endpoint's envelope is
    // the expected Paginated shape).
    return unwrap(`/api/properties/${encodeURIComponent(slug)}`);
  },

  recordView(slug) {
    // View counting is a POST so the GET detail request stays cacheable and
    // retryable; the caller dedupes per slug per session.
    return request(`/api/properties/${encodeURIComponent(slug)}/view`, { method: 'POST' });
  },

  governorates(available = false) {
    return unwrap(`/api/governorates${queryString({ available: available || undefined })}`);
  },

  directorates(governorateId, available = false) {
    return unwrap(
      `/api/directorates${queryString({ governorate_id: governorateId, available: available || undefined })}`,
    );
  },

  dlsDistricts(governorateId, available = false) {
    return unwrap(
      `/api/dls/districts${queryString({ governorate_id: governorateId, available: available || undefined })}`,
    );
  },

  dlsVillages(governorateId, district, available = false) {
    return unwrap(
      `/api/dls/villages${queryString({ governorate_id: governorateId, district, available: available || undefined })}`,
    );
  },

  dlsBasins(governorateId, district, villageCode, available = false) {
    return unwrap(
      `/api/dls/basins${queryString({
        governorate_id: governorateId,
        district,
        village_code: villageCode,
        available: available || undefined,
      })}`,
    );
  },

  propertyTypes(available = false) {
    return unwrap(`/api/property-types${queryString({ available: available || undefined })}`);
  },

  filterMeta() {
    return request('/api/filters/meta');
  },

  siteSettings() {
    return request('/api/site-settings');
  },

  submit(path, payload) {
    return request(path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
  },
};
