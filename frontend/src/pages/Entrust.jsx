import { useState } from 'react';
import { Field, FormError, SuccessBanner, useLeadSubmit } from '../components/LeadForm';
import { PersonFields } from '../components/PersonFields';
import { LocationCascade } from '../components/LocationCascade';
import { usePropertyTypes } from '../lib/queries';
import { localName, useI18n } from '../lib/i18n';
import { formatDunam } from '../lib/format';
import { usePageTitle } from '../lib/usePageTitle';

export function Entrust() {
  const { t } = useI18n();
  usePageTitle(t('page.entrust'));
  const { submit, fieldErrors, formError, submitting, done } = useLeadSubmit('/api/entrustments');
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
    plot_number: '',
    size: '',
    description: '',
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
      plot_number: form.plot_number || undefined,
      size: form.size ? Number(form.size) : undefined,
    });
  }

  if (done) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-16">
        <SuccessBanner>{t('entrust.success')}</SuccessBanner>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl px-4 py-10">
      <h1 className="page-title">{t('page.entrust')}</h1>
      <p className="lede mt-3">{t('entrust.intro')}</p>

      <form onSubmit={onSubmit} className="card mt-6 space-y-4 p-6" noValidate>
        <FormError message={formError} />

        <PersonFields value={form} onChange={setForm} fieldErrors={fieldErrors} />

        <div className="grid gap-4 sm:grid-cols-2">
          <LocationCascade value={form} onChange={setForm} fieldErrors={fieldErrors} required />

          <Field id="plot_number" label={t('label.plotNumber')} error={fieldErrors.plot_number}>
            <input
              type="text"
              maxLength={20}
              className="input"
              placeholder={t('form.plotNumberPlaceholder')}
              value={form.plot_number}
              onChange={(e) => set('plot_number', e.target.value)}
            />
          </Field>
        </div>

        <div className="grid gap-4 sm:grid-cols-2">
          <Field id="property_type_id" label={t('label.landType')} error={fieldErrors.property_type_id}>
            <select
              className="input"
              value={form.property_type_id}
              onChange={(e) => set('property_type_id', e.target.value)}
            >
              <option value="">{t('form.chooseType')}</option>
              {propertyTypes?.map((type) => (
                <option key={type.id} value={type.id}>
                  {localName(type)}
                </option>
              ))}
            </select>
          </Field>

          <div>
            <Field id="size" label={t('form.size')} error={fieldErrors.size}>
              <input
                type="number"
                min="1"
                className="input num"
                value={form.size}
                onChange={(e) => set('size', e.target.value)}
              />
            </Field>
            {form.size && Number(form.size) > 0 && (
              <p className="mt-1 text-sm text-ink-muted">
                {t('form.areaHint', { value: formatDunam(Number(form.size)) })}
              </p>
            )}
          </div>
        </div>

        <Field id="description" label={t('form.description')} error={fieldErrors.description}>
          <textarea
            required
            className="input min-h-32"
            placeholder={t('form.descriptionPlaceholder')}
            value={form.description}
            onChange={(e) => set('description', e.target.value)}
          />
        </Field>

        <button type="submit" className="btn w-full" disabled={submitting}>
          {submitting ? t('common.submitting') : t('entrust.submit')}
        </button>
      </form>
    </div>
  );
}
