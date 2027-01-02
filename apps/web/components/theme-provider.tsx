'use client';

import { createContext, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';

export type ThemeMode = 'light' | 'dark' | 'system';
export type SiteThemeName = 'admin' | 'member' | 'platform';

type SiteThemeContextValue = {
  site: SiteThemeName | null;
  mode: ThemeMode;
  resolvedMode: 'light' | 'dark';
  setMode: (mode: ThemeMode) => void;
};

const SiteThemeContext = createContext<SiteThemeContextValue>({ site: null, mode: 'system', resolvedMode: 'light', setMode: () => undefined });
const validModes: ThemeMode[] = ['light', 'dark', 'system'];
const storageKey = (site: SiteThemeName) => `ybc-theme-${site}`;

function readStoredMode(site: SiteThemeName): ThemeMode {
  if (typeof window === 'undefined') return 'system';
  const value = window.localStorage.getItem(storageKey(site));
  return validModes.includes(value as ThemeMode) ? value as ThemeMode : 'system';
}

function readSystemMode(): 'light' | 'dark' {
  return typeof window !== 'undefined' && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

export function SiteThemeProvider({ site, children }: { site: SiteThemeName; children: ReactNode }) {
  const [mode, setModeState] = useState<ThemeMode>(() => readStoredMode(site));
  const [systemMode, setSystemMode] = useState<'light' | 'dark'>(() => readSystemMode());
  const resolvedMode = mode === 'system' ? systemMode : mode;

  useEffect(() => {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const onChange = (event: MediaQueryListEvent) => setSystemMode(event.matches ? 'dark' : 'light');
    setSystemMode(media.matches ? 'dark' : 'light');
    media.addEventListener?.('change', onChange);
    return () => media.removeEventListener?.('change', onChange);
  }, []);
  useEffect(() => { window.localStorage.setItem(storageKey(site), mode); }, [mode, site]);

  const value = useMemo(() => ({ site, mode, resolvedMode, setMode: (next: ThemeMode) => setModeState(next) }), [mode, resolvedMode, site]);
  return <SiteThemeContext.Provider value={value}><div data-ybc-site={site} data-ybc-theme={resolvedMode} className={`ybc-site-root ybc-site-${site} ${resolvedMode === 'dark' ? 'dark' : ''}`} suppressHydrationWarning>{children}</div></SiteThemeContext.Provider>;
}

export function useSiteTheme() { return useContext(SiteThemeContext); }

export function SiteThemeSelect({ compact = false }: { compact?: boolean }) {
  const { mode, setMode } = useSiteTheme();
  return <label className={compact ? 'sr-only' : 'flex items-center gap-2 text-sm font-semibold text-[var(--site-muted)]'}>
    {!compact && <span>Theme</span>}
    <select aria-label="Theme preference" value={mode} onChange={(event) => setMode(event.target.value as ThemeMode)} className={compact ? 'h-10 w-10 cursor-pointer rounded-xl border-0 bg-transparent text-transparent outline-none' : 'min-h-10 rounded-xl border border-[var(--site-border)] bg-[var(--site-surface)] px-3 text-[var(--site-text)] outline-none transition focus:border-[var(--site-focus)] focus:ring-4 focus:ring-[var(--site-focus)]/15'}>
      <option value="light">Light</option><option value="dark">Dark</option><option value="system">System</option>
    </select>
  </label>;
}

export function ThemeProvider({ children }: { children: ReactNode }) {
  return <><script dangerouslySetInnerHTML={{ __html: `(() => { try { ['admin','member','platform'].forEach((site) => { const key = 'ybc-theme-' + site; const value = localStorage.getItem(key); if (value === 'light' || value === 'dark' || value === 'system') document.documentElement.dataset['ybcTheme' + site] = value; }); } catch (_) {} })()` }} />{children}</>;
}
