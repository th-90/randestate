/** Locale-aware number, price and date formatting (ar-JO vs en-US). */

import { getLang, t } from './i18n';

function locale() {
  return getLang() === 'en' ? 'en-US' : 'ar-JO';
}

// Intl formatters are expensive to build; cache one per locale+options (at
// most a handful — two locales, three option sets).
const numberFormatters = new Map();

function numberFormatter(options) {
  const key = `${locale()}|${JSON.stringify(options ?? {})}`;
  let formatter = numberFormatters.get(key);

  if (!formatter) {
    formatter = new Intl.NumberFormat(locale(), options);
    numberFormatters.set(key, formatter);
  }

  return formatter;
}

const dateFormatters = new Map();

// Units stay OUTSIDE the .num LTR isolate: inside it, the bidi algorithm
// would re-lay the "digits unit" pair with the unit first for an Arabic
// reader. Digits are isolated, the unit flows in normal RTL — so call these
// at render time and render the result next to (never inside) the .num span.
export function CURRENCY() {
  return t('unit.jod');
}

/**
 * Area display: under 1000 m² stays in square metres; 1000 m² and above is
 * shown in dunam (1 dunam = 1000 m²). Returns the formatted number and its
 * unit separately so the unit can stay OUTSIDE the .num LTR isolate (see the
 * note above).
 */
export function formatArea(value) {
  if (value >= 1000) {
    return {
      text: numberFormatter({ maximumFractionDigits: 1 }).format(value / 1000),
      unit: t('unit.dunam'),
    };
  }

  return {
    text: numberFormatter({ maximumFractionDigits: 0 }).format(value),
    unit: t('unit.m2'),
  };
}

export function formatPrice(value) {
  return numberFormatter({ maximumFractionDigits: 0 }).format(value);
}

/**
 * m² → dunam (1 dunam = 1000 m²), for the live "≈ N dunam" hint beside an
 * area input. Kept separate from formatArea, which switches unit at 1000 m².
 */
export function formatDunam(m2) {
  return numberFormatter({ maximumFractionDigits: 3 }).format(m2 / 1000);
}

export function formatViews(value) {
  return numberFormatter().format(value);
}

/** ISO date -> localized date, e.g. Arabic digits and month names under ar-JO. */
export function formatDate(iso) {
  if (!iso) {
    return '';
  }

  let formatter = dateFormatters.get(locale());

  if (!formatter) {
    formatter = new Intl.DateTimeFormat(locale(), {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
    dateFormatters.set(locale(), formatter);
  }

  return formatter.format(new Date(iso));
}
