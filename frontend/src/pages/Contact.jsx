import { useState } from 'react';
import { Field, FormError, SuccessBanner, useLeadSubmit } from '../components/LeadForm';
import { PersonFields } from '../components/PersonFields';
import { useI18n } from '../lib/i18n';
import { usePageTitle } from '../lib/usePageTitle';

export function Contact() {
  const { t } = useI18n();
  usePageTitle(t('page.contact'));
  const { submit, fieldErrors, formError, submitting, done } = useLeadSubmit('/api/contacts');
  const [form, setForm] = useState({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    subject: '',
    message: '',
  });

  function set(key, value) {
    setForm((f) => ({ ...f, [key]: value }));
  }

  async function onSubmit(event) {
    event.preventDefault();
    await submit(form);
  }

  if (done) {
    return (
      <div className="mx-auto max-w-2xl px-4 py-16">
        <SuccessBanner>{t('contact.success')}</SuccessBanner>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl px-4 py-10">
      <h1 className="page-title">{t('page.contact')}</h1>
      <p className="lede mt-3">{t('contact.intro')}</p>

      <form onSubmit={onSubmit} className="card mt-6 space-y-4 p-6" noValidate>
        <FormError message={formError} />

        <PersonFields value={form} onChange={setForm} fieldErrors={fieldErrors} phoneOptional />

        <Field id="subject" label={t('form.subject')} error={fieldErrors.subject}>
          <input
            type="text"
            required
            className="input"
            value={form.subject}
            onChange={(e) => set('subject', e.target.value)}
          />
        </Field>

        <Field id="message" label={t('form.message')} error={fieldErrors.message}>
          <textarea
            required
            className="input min-h-32"
            value={form.message}
            onChange={(e) => set('message', e.target.value)}
          />
        </Field>

        <button type="submit" className="btn w-full" disabled={submitting}>
          {submitting ? t('common.submitting') : t('common.send')}
        </button>
      </form>
    </div>
  );
}
