/** Build a srcset from the API variant map; undefined when there is none.
 *
 * The map is keyed by the exact URL the API returned for the image, so the
 * client never guesses a filename (contract:
 * audits/2026-10-15-api-designer-responsive-images.md). An absent map means
 * "no variants" and degrades to a plain `src`. */
export function srcSetFor(src, variants) {
  const sizes = variants?.[src];
  if (!sizes) return undefined;
  return Object.entries(sizes)
    .map(([w, url]) => `${url} ${w}w`)
    .join(', ');
}
