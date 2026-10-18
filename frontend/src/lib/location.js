import { localName, localized } from './i18n';

/**
 * Drop consecutive duplicate values. Seeded rows often repeat the same name at
 * every level (معان — معان — معان), so the chain reads cleanly. `key` lets
 * callers collapse objects (e.g. detail tiles) by one field.
 */
export function collapseConsecutive(values, key = (value) => value) {
  return values.filter((value, i) => i === 0 || key(value) !== key(values[i - 1]));
}

/**
 * Ordered, localized governorate → directorate → district → village → basin →
 * neighborhood chain for a property, with consecutive duplicates collapsed.
 */
export function locationChain(property) {
  return collapseConsecutive(
    [
      localName(property.governorate),
      localName(property.directorate),
      localized(property.dls_district, property.dls_district_en),
      localized(property.village, property.village_en),
      localized(property.basin, property.basin_en),
      localized(property.neighborhood, property.neighborhood_en),
    ].filter(Boolean),
  );
}
