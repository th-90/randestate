import { Children, cloneElement, useEffect, useRef, useState } from 'react';
import { api, ApiError } from '../lib/api';
import { useI18n } from '../lib/i18n';

/**
 * Shared submit machinery for the four lead forms. The backend returns
 * {message, errors: {field: string[]}} on 422 — identical across endpoints,
 * including cross-field failures from the after() hook — so one handler maps
 * errors onto fields for every form.
 */
export function useLeadSubmit(path, idPrefix = '') {
  const { t } = useI18n();
  const [fieldErrors, setFieldErrors] = useState({});
  const [formError, setFormError] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [done, setDone] = useState(false);

  async function submit(payload) {
    setSubmitting(true);
    setFieldErrors({});
    setFormError('');
    setDone(false);

    try {
      await api.submit(path, payload);
      setDone(true);
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setFieldErrors(
          Object.fromEntries(Object.entries(err.errors).map(([key, messages]) => [key, messages[0]])),
        );
      } else {
        // API messages arrive already localized (Accept-Language header); this
        // is the offline/network fallback for when no message came back.
        setFormError(err instanceof ApiError ? err.message : t('lead.formError'));
      }
    } finally {
      setSubmitting(false);
    }
  }

  // The form-level banner sits above the form; without this the submitter
  // clicks at the bottom, sees nothing happen, and the error stays off-screen.
  // Field errors and the success banner don't need it — both move focus, and
  // the browser scrolls the focused element into view itself.
  useEffect(() => {
    if (formError) {
      window.scrollTo(0, 0);
    }
  }, [formError]);

  // Move focus to the first invalid field so keyboard and screen-reader
  // users hear the error instead of silence (WCAG 3.3.1). Field ids are the
  // backend error keys, so the lookup is direct — prefixed when several forms
  // share a page (the footer newsletter sits below every lead form, and both
  // error on "email"): an unprefixed lookup would steal focus from the
  // footer's Subscribe button into an unrelated form above it (WCAG 2.4.3).
  useEffect(() => {
    const firstField = Object.keys(fieldErrors)[0];

    if (firstField) {
      document.getElementById(idPrefix + firstField)?.focus();
    }
  }, [fieldErrors, idPrefix]);

  return { submit, fieldErrors, formError, submitting, done };
}

/**
 * Renders a labelled control and wires the error message into the control's
 * accessibility attributes (aria-invalid + aria-describedby).
 */
export function Field({ id, label, error, children }) {
  const child = Children.only(children);

  const control = cloneElement(child, {
    id,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': error ? `${id}-error` : undefined,
  });

  return (
    <div>
      <label htmlFor={id} className="label">
        {label}
      </label>
      {control}
      {error && (
        <p id={`${id}-error`} className="field-error">
          {error}
        </p>
      )}
    </div>
  );
}

export function FormError({ message }) {
  if (!message) {
    return null;
  }

  return (
    <p role="alert" className="banner-error">
      {message}
    </p>
  );
}

export function SuccessBanner({ children }) {
  const ref = useRef(null);

  // Move focus onto the banner so keyboard users land on the outcome
  // instead of falling back to document.body.
  useEffect(() => {
    ref.current?.focus();
  }, []);

  return (
    <div
      ref={ref}
      role="status"
      tabIndex={-1}
      className="banner-success outline-none"
    >
      <p className="text-lg font-semibold text-success-text">{children}</p>
    </div>
  );
}