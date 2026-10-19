import { Check, ChevronDown, Filter } from "lucide-react";
import { localName, useI18n } from "../lib/i18n";

/**
 * Land-type multi-select: a native <details> disclosure styled like the other
 * filter inputs, opening a checkbox list. Empty selection means "all types".
 *
 * Native semantics replace the previous role="listbox"/role="option" panel,
 * which nested interactive checkboxes inside options (invalid ARIA) and needed
 * a hand-rolled outside-click/Escape effect. The browser owns open/close and
 * focus; focus leaving the widget closes it so the absolute panel can never
 * stay open over the controls below (WCAG 2.4.11, 2026-10-15 audit #1) —
 * toggling checkboxes never moves focus out, so multi-select is unaffected.
 */
export function TypeMultiSelect({ types, value, onChange }) {
  const { t } = useI18n();

  function toggle(id) {
    onChange(value.includes(id) ? value.filter((v) => v !== id) : [...value, id]);
  }

  const selected = types?.filter((type) => value.includes(type.id)) ?? [];
  const selection =
    selected.length === 0
      ? t("common.all")
      : selected.length === 1
        ? localName(selected[0])
        : t("filter.selectedCount", { count: selected.length });

  return (
    <details
      className="group relative"
      onBlur={(e) => {
        if (!e.currentTarget.contains(e.relatedTarget)) {
          e.currentTarget.open = false;
        }
      }}
    >
      <summary className="input flex cursor-pointer list-none items-center justify-between gap-2 text-start [&::-webkit-details-marker]:hidden">
        <span className="flex min-w-0 items-center gap-2">
          <Filter aria-hidden="true" className="h-4 w-4 shrink-0 text-ink-muted" />
          <span className="truncate">{t("filter.typeLabel", { value: selection })}</span>
        </span>
        <ChevronDown
          aria-hidden="true"
          className="h-4 w-4 shrink-0 text-ink-muted transition-transform group-open:rotate-180"
        />
      </summary>

      <div
        role="group"
        aria-label={t("label.landType")}
        className="absolute z-20 mt-1 w-full rounded-lg border border-line-strong bg-surface p-1 shadow-lg"
      >
        {types?.map((type) => {
          const checked = value.includes(type.id);

          return (
            <label
              key={type.id}
              className="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-accent/10"
            >
              <input
                type="checkbox"
                className="h-4 w-4 accent-accent-solid"
                checked={checked}
                onChange={() => toggle(type.id)}
              />
              <span className="truncate">{localName(type)}</span>
              {checked && (
                <Check aria-hidden="true" className="ms-auto h-4 w-4 shrink-0 text-accent" />
              )}
            </label>
          );
        })}
      </div>
    </details>
  );
}
