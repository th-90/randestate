import { useI18n } from "../lib/i18n";

/**
 * Dual-thumb range slider: two stacked native range inputs share one track,
 * with a typeable number box at each end. The inputs are transparent; only
 * the thumbs are interactive (see `.range` in index.css).
 *
 * ponytail: the two thumbs can overlap when min and max are close, so one
 * becomes hard to grab. Accepted ceiling — the number boxes at each end are
 * the reliable input. Upgrade path: a single input with two pointer-driven
 * handles, if the overlap proves a real problem.
 */
export function RangeSlider({
  label,
  min,
  max,
  minBound,
  maxBound,
  step = 1,
  onChange,
}) {
  const { t } = useI18n();

  function setMin(next) {
    onChange(Math.min(Math.max(next, minBound), max), max);
  }

  function setMax(next) {
    onChange(min, Math.max(Math.min(next, maxBound), min));
  }

  return (
    <div>
      <label className="label">{label}</label>
      <div className="flex items-center gap-2">
        <input
          type="number"
          className="input num w-24 shrink-0"
          min={minBound}
          max={maxBound}
          value={min}
          onChange={(e) =>
            setMin(e.target.value === "" ? minBound : Number(e.target.value))
          }
          aria-label={`${label} ${t("filter.min")}`}
        />
        <div className="relative h-6 flex-1">
          <div
            aria-hidden="true"
            className="absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 rounded-full bg-line-strong"
          />
          <input
            type="range"
            className="range"
            min={minBound}
            max={maxBound}
            step={step}
            value={min}
            onChange={(e) => setMin(Number(e.target.value))}
            aria-label={`${label} ${t("filter.min")}`}
          />
          <input
            type="range"
            className="range"
            min={minBound}
            max={maxBound}
            step={step}
            value={max}
            onChange={(e) => setMax(Number(e.target.value))}
            aria-label={`${label} ${t("filter.max")}`}
          />
        </div>
        <input
          type="number"
          className="input num w-24 shrink-0"
          min={minBound}
          max={maxBound}
          value={max}
          onChange={(e) =>
            setMax(e.target.value === "" ? maxBound : Number(e.target.value))
          }
          aria-label={`${label} ${t("filter.max")}`}
        />
      </div>
    </div>
  );
}