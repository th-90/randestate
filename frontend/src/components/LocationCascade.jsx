import { Field } from './LeadForm';
import {
  useDlsBasins,
  useDlsDistricts,
  useDlsVillages,
  useGovernorates,
} from '../lib/queries';
import { localName, localized, useI18n } from '../lib/i18n';

/**
 * The governorate → district → village → basin cascade shared by the entrust
 * and property-request forms. Owns the four queries and the reset-on-change
 * rule (picking a level clears the levels below it) — the part most likely to
 * drift if copied. Renders the four fields as a fragment so the parent form
 * controls the grid.
 *
 * `available` limits each level to places that have published listings
 * (FilterBar's read-only use); the lead forms pass false so a seller/buyer can
 * name a place with no public listing yet. `required` marks governorate and
 * district required (entrust). `onChange` is the form's state setter.
 */
export function LocationCascade({
  value,
  onChange,
  fieldErrors,
  available = false,
  required = false,
}) {
  const { t } = useI18n();
  const set = (partial) => onChange((f) => ({ ...f, ...partial }));

  const { data: governorates } = useGovernorates(available);
  const governorateId = value.governorate_id ? Number(value.governorate_id) : undefined;
  const district = value.dls_district || undefined;
  const villageCode = value.village_code ? Number(value.village_code) : undefined;

  const { data: districts } = useDlsDistricts(governorateId, available);
  const { data: villages } = useDlsVillages(governorateId, district, available);
  const { data: basins } = useDlsBasins(governorateId, district, villageCode, available);

  return (
    <>
      <Field id="governorate_id" label={t('label.governorate')} error={fieldErrors.governorate_id}>
        <select
          required={required}
          className="input"
          value={value.governorate_id}
          onChange={(e) =>
            set({
              governorate_id: e.target.value,
              dls_district: '',
              village_code: '',
              basin_number: '',
            })
          }
        >
          <option value="">{t('form.chooseGovernorate')}</option>
          {governorates?.map((gov) => (
            <option key={gov.id} value={gov.id}>
              {localName(gov)}
            </option>
          ))}
        </select>
      </Field>

      <Field id="dls_district" label={t('label.district')} error={fieldErrors.dls_district}>
        <select
          required={required}
          className="input"
          disabled={!value.governorate_id}
          value={value.dls_district}
          onChange={(e) => set({ dls_district: e.target.value, village_code: '', basin_number: '' })}
        >
          <option value="">{t('form.chooseDistrict')}</option>
          {districts?.map((d) => (
            <option key={d.district} value={d.district}>
              {localized(d.district, d.district_en)}
            </option>
          ))}
        </select>
      </Field>

      <Field id="village_code" label={t('label.village')} error={fieldErrors.village_code}>
        <select
          className="input"
          disabled={!value.dls_district}
          value={value.village_code}
          onChange={(e) => set({ village_code: e.target.value, basin_number: '' })}
        >
          <option value="">{t('form.chooseVillage')}</option>
          {villages?.map((v) => (
            <option key={v.village_code} value={v.village_code}>
              {localized(v.village, v.village_en)}
            </option>
          ))}
        </select>
      </Field>

      <Field id="basin_number" label={t('label.basin')} error={fieldErrors.basin_number}>
        <select
          className="input"
          disabled={!value.village_code}
          value={value.basin_number}
          onChange={(e) => set({ basin_number: e.target.value })}
        >
          <option value="">{t('form.chooseBasin')}</option>
          {basins?.map((b) => (
            <option key={b.basin_number} value={b.basin_number}>
              {localized(b.basin, b.basin_en)}
            </option>
          ))}
        </select>
      </Field>
    </>
  );
}
