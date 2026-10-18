import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Mail, MapPin, Phone, Smartphone } from 'lucide-react';
import { useSiteSettings } from '../lib/queries';
import { useI18n } from '../lib/i18n';
import { useLeadSubmit } from './LeadForm';

export function Footer() {
  const { data: settings } = useSiteSettings();
  const { submit, fieldErrors, formError, submitting, done } = useLeadSubmit('/api/newsletter', 'newsletter-');
  const { t, lang } = useI18n();

  // The settings table is single-language (Arabic, edited in the admin panel),
  // so English mode reads the built-in bilingual strings — otherwise the
  // English footer would carry the Arabic company name and tagline.
  const companyName = lang === 'en' ? t('site.name') : (settings?.company_name ?? t('site.name'));
  const tagline = lang === 'en' ? t('site.tagline') : (settings?.footer_tagline ?? t('site.tagline'));
  const address = lang === 'en' ? t('site.address') : (settings?.contact_address ?? t('site.address'));
  const [email, setEmail] = useState('');
  const error = fieldErrors.email ?? formError;

  useEffect(() => {
    if (done) {
      setEmail('');
    }
  }, [done]);

  async function subscribe(event) {
    event.preventDefault();
    await submit({ email });
  }

  return (
    <footer className="mt-16 border-t border-line bg-surface">
      <div className="mx-auto grid max-w-6xl gap-8 px-4 py-10 md:grid-cols-3">
        <div>
          <h2 className="text-base font-bold text-ink">{companyName}</h2>
          <p className="mt-2 text-sm text-ink-muted">{tagline}</p>
        </div>

        <div>
          <h2 className="text-base font-bold text-ink">{t('footer.quickLinks')}</h2>
          <ul className="mt-2 space-y-1.5 text-sm text-ink-muted">
            {/* inline-block py-1.5: bare inline anchors are ~17-20px tall —
                under WCAG 2.5.8's 24px minimum and this codebase's 44px
                standard. Padding is vertical-only, so the RTL list still
                starts at the right edge. */}
            <li><Link className="inline-block py-1.5 hover:text-accent-hover" to="/properties">{t('nav.properties')}</Link></li>
            <li><Link className="inline-block py-1.5 hover:text-accent-hover" to="/entrust">{t('page.entrust')}</Link></li>
            <li><Link className="inline-block py-1.5 hover:text-accent-hover" to="/request">{t('nav.request')}</Link></li>
            <li><Link className="inline-block py-1.5 hover:text-accent-hover" to="/contact">{t('nav.contact')}</Link></li>
          </ul>
        </div>

        <div>
          <h2 className="text-base font-bold text-ink">{t('footer.getInTouch')}</h2>
          <ul className="mt-2 space-y-1.5 text-sm text-ink-muted">
            <li className="flex items-center gap-2">
              <Phone aria-hidden="true" className="h-4 w-4 shrink-0" />
              <span className="num">{settings?.contact_phone ?? ''}</span>
            </li>
            <li className="flex items-center gap-2">
              <Smartphone aria-hidden="true" className="h-4 w-4 shrink-0" />
              <span className="num">{settings?.contact_phone2 ?? ''}</span>
            </li>
            <li className="flex items-center gap-2">
              <Mail aria-hidden="true" className="h-4 w-4 shrink-0" />
              <span className="num">{settings?.contact_email ?? ''}</span>
            </li>
            <li className="flex items-center gap-2">
              <MapPin aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0" />
              {/* Two address lines in both languages — \n renders as a line
                  break via whitespace-pre-line. */}
              <span className="whitespace-pre-line">{address}</span>
            </li>
          </ul>

          <form onSubmit={subscribe} className="mt-4" aria-label={t('footer.newsletter')}>
            <label htmlFor="newsletter-email" className="label">
              {t('footer.newsletterLabel')}
            </label>
            <div className="flex gap-2">
              {/* min-w-0 on the input: its automatic minimum (~175px) plus
                  the shrink-0 button exceeds the 224px column at 768-975px
                  and pushed the whole page into horizontal scroll. */}
              <input
                id="newsletter-email"
                type="email"
                required
                autoComplete="email"
                className="input min-w-0"
                placeholder={t('footer.emailPlaceholder')}
                value={email}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? 'newsletter-email-error' : undefined}
                onChange={(e) => setEmail(e.target.value)}
              />
              <button type="submit" className="btn shrink-0" disabled={submitting}>
                {submitting ? t('common.submitting') : t('footer.subscribe')}
              </button>
            </div>
            {done && (
              <p id="newsletter-email-success" role="status" className="field-success">
                {t('footer.subscribed')}
              </p>
            )}
            {error && (
              // role="alert": the success path already announces via
              // role="status"; the error path was the silent one (WCAG 4.1.3).
              <p id="newsletter-email-error" role="alert" className="field-error">
                {error}
              </p>
            )}
          </form>
        </div>
      </div>

      <div className="border-t border-line py-4 text-center text-xs text-ink-faint">
        © {new Date().getFullYear()} {companyName}
      </div>
    </footer>
  );
}
