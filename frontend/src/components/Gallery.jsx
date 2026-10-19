import { useState } from 'react';
import { useI18n } from '../lib/i18n';
import { directionalIcons } from '../lib/direction';
import { srcSetFor } from '../lib/image';

/** Accessible gallery: the cover photo leads, thumbnails + arrows navigate. */
export function Gallery({ cover, images, image_variants, alt }) {
  const [index, setIndex] = useState(0);
  const { lang, t } = useI18n();

  // The cover photo leads the gallery — it is what the listing card shows,
  // so the detail page must open on the same image. A cover that is also in
  // the gallery appears once, at the front.
  const all = cover ? [cover, ...images.filter((src) => src !== cover)] : images;

  if (all.length === 0) {
    return (
      <div className="flex aspect-[16/9] items-center justify-center rounded-2xl bg-surface-2 text-6xl" aria-hidden="true">
        🏞️
      </div>
    );
  }

  const current = all[Math.min(index, all.length - 1)];

  // Buttons sit on the start/end edges via logical utilities, which render
  // exactly as before under RTL; only the chevron direction flips.
  const { PrevIcon, NextIcon } = directionalIcons(lang);

  function step(delta) {
    setIndex((i) => (i + delta + all.length) % all.length);
  }

  return (
    <figure>
      <div className="relative aspect-[16/9] overflow-hidden rounded-2xl bg-surface-2">
        <img
          src={current}
          srcSet={srcSetFor(current, image_variants)}
          sizes="(min-width:1024px) 728px, 100vw"
          alt={alt}
          className="h-full w-full object-cover"
        />
        {/* alt is identical for every frame, so the swap alone changes nothing
            in the accessibility tree — announce position instead (WCAG 4.1.3).
            Not on <figure>: that would re-announce the whole gallery. */}
        <p role="status" className="sr-only">
          {t('a11y.imageOf', { i: index + 1, n: all.length })}
        </p>

        {all.length > 1 && (
          <>
            <button
              type="button"
              className="overlay-btn absolute top-1/2 start-3 -translate-y-1/2"
              onClick={() => step(-1)}
              aria-label={t('a11y.prevImage')}
            >
              <PrevIcon aria-hidden="true" className="h-5 w-5" />
            </button>
            <button
              type="button"
              className="overlay-btn absolute top-1/2 end-3 -translate-y-1/2"
              onClick={() => step(1)}
              aria-label={t('a11y.nextImage')}
            >
              <NextIcon aria-hidden="true" className="h-5 w-5" />
            </button>
          </>
        )}
      </div>

      {all.length > 1 && (
        <div className="mt-2 flex gap-2 overflow-x-auto" aria-label={t('a11y.imageGallery')}>
          {all.map((src, i) => (
            <button
              key={src + i}
              type="button"
              aria-current={i === index}
              aria-label={t('a11y.imageOf', { i: i + 1, n: all.length })}
              className={`h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 ${
                i === index ? 'border-accent-solid' : 'border-transparent opacity-70 hover:opacity-100'
              }`}
              onClick={() => setIndex(i)}
            >
              <img
                src={src}
                srcSet={srcSetFor(src, image_variants)}
                sizes="96px"
                alt=""
                className="h-full w-full object-cover"
              />
            </button>
          ))}
        </div>
      )}
    </figure>
  );
}
