/**
 * Theme store: mirrors lib/i18n.jsx — a module-level value, a subscriber set,
 * and a useSyncExternalStore hook. No Context, no dependency.
 *
 * The class is applied at module load (main.jsx imports this before App), so a
 * stored 'dark' lands on <html> before React renders — the same pre-mount
 * window i18n uses for lang/dir. Residual risk, documented in
 * audits/2026-10-07-ux-designer-modern-refresh.md: a browser that paints before
 * deferred module scripts run could show one light frame.
 */
import { useSyncExternalStore } from 'react';

const THEME_STORAGE_KEY = 'randestate.theme';

function readStoredTheme() {
  try {
    const stored = window.localStorage.getItem(THEME_STORAGE_KEY);
    return stored === 'dark' || stored === 'light' ? stored : null;
  } catch {
    return null; // storage can be unavailable (private mode, policy)
  }
}

function systemTheme() {
  return typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-color-scheme: dark)').matches
    ? 'dark'
    : 'light';
}

// First visit follows the OS; after that the stored choice wins.
let theme = readStoredTheme() ?? systemTheme();

const subscribers = new Set();

function applyTheme() {
  document.documentElement.classList.toggle('dark', theme === 'dark');

  // Mobile browser chrome follows the canvas token, so there is no second
  // source of truth for the hex. color-scheme (native scrollbars, controls,
  // autofill) is set in index.css off the same class.
  const canvas = getComputedStyle(document.documentElement)
    .getPropertyValue('--color-canvas')
    .trim();

  if (canvas) {
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', canvas);
  }
}

applyTheme();

function getTheme() {
  return theme;
}

export function setTheme(next) {
  if (next === theme) {
    return;
  }

  theme = next;

  try {
    window.localStorage.setItem(THEME_STORAGE_KEY, next);
  } catch {
    // Storage unavailable: keep the session theme without crashing.
  }

  applyTheme();

  for (const notify of subscribers) {
    notify();
  }
}

export function toggleTheme() {
  setTheme(theme === 'dark' ? 'light' : 'dark');
}

function subscribeTheme(notify) {
  subscribers.add(notify);

  return () => {
    subscribers.delete(notify);
  };
}

/** Subscribe a component to theme changes. Re-renders it on toggle. */
export function useTheme() {
  const current = useSyncExternalStore(subscribeTheme, getTheme, getTheme);

  return { theme: current, toggleTheme };
}
