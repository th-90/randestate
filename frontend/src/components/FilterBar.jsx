import { useEffect, useState } from "react";
import { Search, RotateCcw, ArrowUpDown } from "lucide-react";
import {
  useGovernorates,
  useDlsDistricts,
  useDlsVillages,
  useDlsBasins,
  usePropertyTypes,
  useFilterMeta,
} from "../lib/queries";
import { localName, localized, useI18n } from "../lib/i18n";
import { RangeSlider } from "./RangeSlider";
import { TypeMultiSelect } from "./TypeMultiSelect";

// Labels are keys, resolved inside render so they follow the active language.
const SORTS = [
  { value: "newest", labelKey: "sort.newest" },
  { value: "oldest", labelKey: "sort.oldest" },
  { value: "price_asc", labelKey: "sort.priceAsc" },
  { value: "price_desc", labelKey: "sort.priceDesc" },
  { value: "size_asc", labelKey: "sort.sizeAsc" },
  { value: "size_desc", labelKey: "sort.sizeDesc" },
  { value: "popular", labelKey: "sort.popular" },
];

// Slider bounds: the max end is the largest value in the DB (fetched via
// /api/filters/meta), so a thumb at the edge means "no limit" and is not
// sent to the API. These fallbacks cover the brief window before the meta
// query resolves.
const PRICE_MIN = 0;
const AREA_MIN = 0;
const PRICE_MAX_FALLBACK = 500_000;
const AREA_MAX_FALLBACK = 10_000;

export function FilterBar({ filters, onChange }) {
  // Only locations and land types that actually have published properties
  // are offered, so a pick can never be a dead end.
  const { data: governorates } = useGovernorates(true);
  const { data: propertyTypes } = usePropertyTypes(true);
  const { data: meta } = useFilterMeta();
  const { t } = useI18n();

  // Largest values in the DB; the slider max thumb sits on these when "no
  // limit" is selected.
  const priceMax = meta?.max_price ?? PRICE_MAX_FALLBACK;
  const areaMax = meta?.max_size ?? AREA_MAX_FALLBACK;

  const [draft, setDraft] = useState(filters);

  // The cascade follows the draft, not the committed URL filters: picking a
  // governorate must populate the district list before the form is submitted.
  // Each level is restricted to values that published properties actually
  // have, so a pick can never be a dead end.
  const { data: districts } = useDlsDistricts(draft.governorate_id, true);
  const { data: villages } = useDlsVillages(
    draft.governorate_id,
    draft.dls_district,
    true,
  );
  const { data: basins } = useDlsBasins(
    draft.governorate_id,
    draft.dls_district,
    draft.village_code,
    true,
  );

  // The URL is the source of truth. Resync the draft whenever the filter
  // values change from outside (back/forward, a shared link), but ignore
  // page-only changes so pagination never clobbers in-progress edits.
  const filterKey = JSON.stringify({ ...filters, page: undefined });

  useEffect(() => {
    setDraft((d) => ({ ...d, ...filters, page: undefined }));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [filterKey]);

  function submit(event) {
    event.preventDefault();
    onChange({ ...draft, page: 1 });
  }

  function reset() {
    const cleared = { sort: draft.sort ?? "newest" };
    setDraft(cleared);
    onChange({ ...cleared, page: 1 });
  }

  return (
    <form onSubmit={submit} className="card p-4" aria-label={t("filter.form")}>
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div className="col-span-full">
          <label htmlFor="f-search" className="label">
            {t("filter.search")}
          </label>
          <input
            id="f-search"
            type="search"
            className="input"
            placeholder={t("filter.searchPlaceholder")}
            value={draft.search ?? ""}
            onChange={(e) =>
              setDraft((d) => ({ ...d, search: e.target.value }))
            }
          />
        </div>

        <div>
          <label htmlFor="f-governorate" className="label">
            {t("filter.governorate")}
          </label>
          <select
            id="f-governorate"
            className="input"
            value={draft.governorate_id ?? ""}
            onChange={(e) =>
              setDraft((d) => ({
                ...d,
                governorate_id: e.target.value
                  ? Number(e.target.value)
                  : undefined,
                dls_district: undefined,
                village_code: undefined,
                basin_number: undefined,
              }))
            }
          >
            <option value="">{t("common.all")}</option>
            {governorates?.map((g) => (
              <option key={g.id} value={g.id}>
                {localName(g)}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label htmlFor="f-district" className="label">
            {t("filter.district")}
          </label>
          <select
            id="f-district"
            className="input"
            value={draft.dls_district ?? ""}
            disabled={!draft.governorate_id}
            onChange={(e) =>
              setDraft((d) => ({
                ...d,
                dls_district: e.target.value || undefined,
                village_code: undefined,
                basin_number: undefined,
              }))
            }
          >
            <option value="">{t("common.all")}</option>
            {districts?.map((district) => (
              <option key={district.district} value={district.district}>
                {localized(district.district, district.district_en)}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label htmlFor="f-village" className="label">
            {t("filter.village")}
          </label>
          <select
            id="f-village"
            className="input"
            value={draft.village_code ?? ""}
            disabled={!draft.dls_district}
            onChange={(e) =>
              setDraft((d) => ({
                ...d,
                village_code: e.target.value
                  ? Number(e.target.value)
                  : undefined,
                basin_number: undefined,
              }))
            }
          >
            <option value="">{t("common.all")}</option>
            {villages?.map((v) => (
              <option key={v.village_code} value={v.village_code}>
                {localized(v.village, v.village_en)}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label htmlFor="f-basin" className="label">
            {t("filter.basin")}
          </label>
          <select
            id="f-basin"
            className="input"
            value={draft.basin_number ?? ""}
            disabled={!draft.village_code}
            onChange={(e) =>
              setDraft((d) => ({
                ...d,
                basin_number: e.target.value
                  ? Number(e.target.value)
                  : undefined,
              }))
            }
          >
            <option value="">{t("common.all")}</option>
            {basins?.map((b) => (
              <option key={b.basin_number} value={b.basin_number}>
                {localized(b.basin, b.basin_en)}
              </option>
            ))}
          </select>
        </div>

        <div className="lg:col-span-2">
          <RangeSlider
            label={t("filter.price")}
            min={draft.min_price ?? PRICE_MIN}
            max={draft.max_price ?? priceMax}
            minBound={PRICE_MIN}
            maxBound={priceMax}
            step={1000}
            onChange={(min, max) =>
              setDraft((d) => ({
                ...d,
                min_price: min > PRICE_MIN ? min : undefined,
                max_price: max < priceMax ? max : undefined,
              }))
            }
          />
        </div>

        <div className="lg:col-span-2">
          <RangeSlider
            label={t("label.area")}
            min={draft.min_size ?? AREA_MIN}
            max={draft.max_size ?? areaMax}
            minBound={AREA_MIN}
            maxBound={areaMax}
            step={100}
            onChange={(min, max) =>
              setDraft((d) => ({
                ...d,
                min_size: min > AREA_MIN ? min : undefined,
                max_size: max < areaMax ? max : undefined,
              }))
            }
          />
        </div>

        <div className="flex flex-wrap items-end justify-center gap-3 col-span-full">
          <div className="w-full sm:w-56">
            <TypeMultiSelect
              types={propertyTypes}
              value={draft.property_type_id ?? []}
              onChange={(ids) =>
                setDraft((d) => ({
                  ...d,
                  property_type_id: ids.length > 0 ? ids : undefined,
                }))
              }
            />
          </div>

          <div className="relative w-full sm:w-56">
            <ArrowUpDown
              aria-hidden="true"
              className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted"
            />
            <select
              id="f-sort"
              className="input ps-9"
              aria-label={t("filter.sort")}
              value={draft.sort ?? "newest"}
              onChange={(e) => setDraft((d) => ({ ...d, sort: e.target.value }))}
            >
              {SORTS.map((s) => (
                <option key={s.value} value={s.value}>
                  {t(s.labelKey)}
                </option>
              ))}
            </select>
          </div>
        </div>

        <div className="flex flex-wrap items-center justify-center gap-3 col-span-full">
          <button type="submit" className="btn w-44">
            <Search aria-hidden="true" className="h-4 w-4" />
            {t("filter.search")}
          </button>

          <button type="button" className="btn-secondary w-44" onClick={reset}>
            <RotateCcw aria-hidden="true" className="h-4 w-4" />
            {t("filter.reset")}
          </button>
        </div>
      </div>
    </form>
  );
}
