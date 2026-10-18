import { useState } from 'react';
import { Field, FormError, SuccessBanner, useLeadSubmit } from '../components/LeadForm';
import { PersonFields } from '../components/PersonFields';
import { LocationCascade } from '../components/LocationCascade';
import { usePropertyTypes } from '../lib/queries';
import { localName, useI18n } from '../lib/i18n';
import { formatDunam } from '../lib/format';
import { usePageTitle } from '../lib/usePageTitle';

export function PropertyRequest() {
  const { t } = useI18n();
  usePageTitle(t('page.request'));
  const { submit, fieldErrors, formError, submitting, done } = useLeadSubmit('/api/property-requests');
  const { data: propertyTypes } = usePropertyTypes();

  const [form, setForm] = useState({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    property_type_id: '',
    governorate_id: '',
    dls_district: '',
    village_code: '',
    basin_number: '',
    min_price: '',
    max_price: '',
    min_size: '',
    max_size: '',
    message: '',
  });

  function set(key, value) {
    setForm((f) => ({ ...f, [key]: value }));
  }

  async function onSubmit(event) {
    event.preventDefault();

    await submit({
      ...form,
      property_type_id: form.property_type_id ? Number(form.property_type_id) : undefined,
      governorate_id: form.governorate_id ? Number(form.governorate_id) : undefined,
      village_code: form.village_code ? Number(form.village_code) : undefined,
      basin_number: form.basin_number ? Number(form.basin_number) : undefined,
      min_price: form.min_price ? Number(form.min_price) : undefined,
      max_price: form.max_price ? Number(form.max_price) : undefined,
      min_size: form.min_size ? Number(form.min_size) : undefined,
      max_size: form.max_size ? Number(form.max_size) : undefined,
    });
  }

  if (done) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-16">
        <SuccessBanner>{t('request.success')}</SuccessBanner>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl px-4 py-10">
      <h1 className="page-title">{t('page.request')}</h1>
      <p className="lede mt-3">{t('request.intro')}</p>

      <form onSubmit={onSubmit} className="card mt-6 space-y-4 p-6" noValidate>
        <FormError message={formError} />

        <PersonFields value={form} onChange={setForm} fieldErrors={fieldErrors} phoneOptional />

        <div className="grid gap-4 sm:grid-cols-2">
          <Field id="property_type_id" label={t('label.landType')} error={fieldErrors.property_type_id}>
            <select
              className="input"
              value={form.property_type_id}
              onChange={(e) => set('property_type_id', e.target.value)}
            >
              <option value="">{t('common.all')}</option>
              {propertyTypes?.map((type) => (
                <option key={type.id} value={type.id}>
                  {localName(type)}
                </option>
              ))}
            </select>
          </Field>

          <LocationCascade value={form} onChange={setForm} fieldErrors={fieldErrors} />
        </div>

        <fieldset className="range-group">
          <legend>{t('form.priceRange')}</legend>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field id="min_price" label={t('form.minPrice')} error={fieldErrors.min_price}>
              <input
                type="number"
                min="0"
                className="input num"
                value={form.min_price}
                onChange={(e) => set('min_price', e.target.value)}
              />
            </Field>

            <Field id="max_price" label={t('form.maxPrice')} error={fieldErrors.max_price}>
              <input
                type="number"
                min="0"
                className="input num"
                value={form.max_price}
                onChange={(e) => set('max_price', e.target.value)}
              />
            </Field>
          </div>
        </fieldset>

        <fieldset className="range-group">
          <legend>{t('form.sizeRange')}</legend>
          <div className="grid gap-4 sm:grid-cols-2">
            <Field id="min_size" label={t('form.minSize')} error={fieldErrors.min_size}>
              <input
                type="number"
                min="0"
                className="input num"
                value={form.min_size}
                onChange={(e) => set('min_size', e.target.value)}
              />
            </Field>

            <Field id="max_size" label={t('form.maxSize')} error={fieldErrors.max_size}>
              <input
                type="number"
                min="0"
                className="input num"
                value={form.max_size}
                onChange={(e) => set('max_size', e.target.value)}
              />
            </Field>
          </div>
          {form.max_size && Number(form.max_size) > 0 && (
            <p className="mt-2 text-sm text-ink-muted">
              {t('form.areaHint', { value: formatDunam(Number(form.max_size)) })}
            </p>
          )}
        </fieldset>

        <Field id="message" label={t('form.notesOptional')} error={fieldErrors.message}>
          <textarea
            className="input min-h-24"
            value={form.message}
            onChange={(e) => set('message', e.target.value)}
          />
        </Field>

        <button type="submit" className="btn w-full" disabled={submitting}>
          {submitting ? t('common.submitting') : t('request.submit')}
        </button>
      </form>
    </div>
  );
}
