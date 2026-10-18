import { Field } from './LeadForm';
import { useI18n } from '../lib/i18n';

/**
 * The first/last/email/phone identity fieldset shared by the contact, entrust
 * and property-request forms. `phoneOptional` switches the phone label.
 * `onChange` is the form's state setter (accepts a functional update).
 */
export function PersonFields({ value, onChange, fieldErrors, phoneOptional = false }) {
  const { t } = useI18n();
  const set = (partial) => onChange((f) => ({ ...f, ...partial }));

  return (
    <>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="first_name" label={t('form.firstName')} error={fieldErrors.first_name}>
          <input
            type="text"
            required
            className="input"
            autoComplete="given-name"
            value={value.first_name}
            onChange={(e) => set({ first_name: e.target.value })}
          />
        </Field>

        <Field id="last_name" label={t('form.lastName')} error={fieldErrors.last_name}>
          <input
            type="text"
            required
            className="input"
            autoComplete="family-name"
            value={value.last_name}
            onChange={(e) => set({ last_name: e.target.value })}
          />
        </Field>
      </div>

      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="email" label={t('form.email')} error={fieldErrors.email}>
          <input
            type="email"
            required
            className="input num"
            autoComplete="email"
            value={value.email}
            onChange={(e) => set({ email: e.target.value })}
          />
        </Field>

        <Field
          id="phone"
          label={phoneOptional ? t('form.phoneOptional') : t('form.phone')}
          error={fieldErrors.phone}
        >
          <input
            type="tel"
            className="input num"
            autoComplete="tel"
            value={value.phone}
            onChange={(e) => set({ phone: e.target.value })}
          />
        </Field>
      </div>
    </>
  );
}
