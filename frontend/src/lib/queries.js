import { useQuery } from '@tanstack/react-query';
import { api } from './api';

export const queryKeys = {
  properties: (filters) => ['properties', filters],
  featured: () => ['properties', 'featured-list'],
  property: (slug) => ['property', slug],
  governorates: (available = false) => ['governorates', available],
  directorates: (governorateId, available = false) => ['directorates', governorateId, available],
  dlsDistricts: (governorateId, available = false) => ['dls-districts', governorateId, available],
  dlsVillages: (governorateId, district, available = false) =>
    ['dls-villages', governorateId, district, available],
  dlsBasins: (governorateId, district, villageCode, available = false) =>
    ['dls-basins', governorateId, district, villageCode, available],
  propertyTypes: (available = false) => ['property-types', available],
  filterMeta: () => ['filters', 'meta'],
  siteSettings: () => ['site-settings'],
};

export function useProperties(filters) {
  return useQuery({
    queryKey: queryKeys.properties(filters),
    queryFn: () => api.properties(filters),
    placeholderData: (previous) => previous,
  });
}

export function useFeaturedProperties() {
  return useQuery({
    queryKey: queryKeys.featured(),
    queryFn: () => api.featuredProperties(),
  });
}

export function useProperty(slug) {
  return useQuery({
    queryKey: queryKeys.property(slug),
    queryFn: () => api.property(slug),
    enabled: slug.length > 0,
  });
}

export function useGovernorates(available = false) {
  return useQuery({
    queryKey: queryKeys.governorates(available),
    queryFn: () => api.governorates(available),
    staleTime: 10 * 60 * 1000,
  });
}

export function useDirectorates(governorateId, available = false) {
  return useQuery({
    queryKey: queryKeys.directorates(governorateId ?? 0, available),
    queryFn: () => api.directorates(governorateId, available),
    enabled: governorateId !== undefined,
    staleTime: 10 * 60 * 1000,
  });
}

export function useDlsDistricts(governorateId, available = false) {
  return useQuery({
    queryKey: queryKeys.dlsDistricts(governorateId ?? 0, available),
    queryFn: () => api.dlsDistricts(governorateId, available),
    enabled: governorateId !== undefined,
    staleTime: 10 * 60 * 1000,
  });
}

export function useDlsVillages(governorateId, district, available = false) {
  return useQuery({
    queryKey: queryKeys.dlsVillages(governorateId ?? 0, district ?? '', available),
    queryFn: () => api.dlsVillages(governorateId, district, available),
    enabled: governorateId !== undefined && district !== undefined,
    staleTime: 10 * 60 * 1000,
  });
}

export function useDlsBasins(governorateId, district, villageCode, available = false) {
  return useQuery({
    queryKey: queryKeys.dlsBasins(governorateId ?? 0, district ?? '', villageCode ?? 0, available),
    queryFn: () => api.dlsBasins(governorateId, district, villageCode, available),
    enabled: governorateId !== undefined && district !== undefined && villageCode !== undefined,
    staleTime: 10 * 60 * 1000,
  });
}

export function usePropertyTypes(available = false) {
  return useQuery({
    queryKey: queryKeys.propertyTypes(available),
    queryFn: () => api.propertyTypes(available),
    staleTime: 10 * 60 * 1000,
  });
}

export function useFilterMeta() {
  return useQuery({
    queryKey: queryKeys.filterMeta(),
    queryFn: () => api.filterMeta(),
    staleTime: 10 * 60 * 1000,
  });
}

export function useSiteSettings() {
  return useQuery({
    queryKey: queryKeys.siteSettings(),
    queryFn: () => api.siteSettings(),
    staleTime: 10 * 60 * 1000,
  });
}
