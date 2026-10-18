import { ChevronLeft, ChevronRight, ArrowLeft, ArrowRight } from 'lucide-react';

/**
 * Directional icons follow the reading direction: "forward"/"next" points left
 * under RTL and right under LTR; "back"/"previous" mirrors it. One place to
 * change the rule — the gallery, pagination, home "view all" and detail "back"
 * all read from here.
 */
export function directionalIcons(lang) {
  const rtl = lang === 'ar';

  return {
    PrevIcon: rtl ? ChevronRight : ChevronLeft,
    NextIcon: rtl ? ChevronLeft : ChevronRight,
    BackIcon: rtl ? ArrowRight : ArrowLeft,
    ForwardIcon: rtl ? ArrowLeft : ArrowRight,
  };
}
