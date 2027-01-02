'use client';

import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { apiFetch, API_URL } from '@/lib/api';
import { Branding, defaultBranding } from '@/lib/branding';
import { useSiteTheme } from '@/components/theme-provider';

const BrandingContext = createContext<{ branding: Branding; refresh: () => Promise<void> }>({ branding: defaultBranding, refresh: async () => {} });

export function BrandingProvider({ children }: { children: ReactNode }) {
  const [branding, setBranding] = useState(defaultBranding);
  const refresh = async () => {
    try { const result = await apiFetch<{ data: { branding?: Branding } }>('/v1/public/church'); if (result.data.branding) setBranding({ ...defaultBranding, ...result.data.branding }); } catch { /* text fallback remains available while API is offline */ }
  };
  useEffect(() => { void refresh(); const handler = () => void refresh(); window.addEventListener('ybc:branding-updated', handler); return () => window.removeEventListener('ybc:branding-updated', handler); }, []);
  useEffect(() => { const root = document.documentElement; const rgb = (hex: string) => { const value = hex.replace('#', ''); return value.length === 6 ? `${parseInt(value.slice(0, 2), 16)} ${parseInt(value.slice(2, 4), 16)} ${parseInt(value.slice(4, 6), 16)}` : '17 17 17'; }; root.style.setProperty('--ybc-red', rgb(branding.primary_color)); root.style.setProperty('--ybc-primary', rgb(branding.primary_color)); root.style.setProperty('--ybc-red-hover', rgb(branding.secondary_color)); root.style.setProperty('--ybc-yellow', rgb(branding.accent_color)); root.style.setProperty('--ybc-background', rgb(branding.background_color)); root.style.setProperty('--ybc-dark-background', rgb(branding.dark_background_color)); root.style.setProperty('--ybc-black', rgb(branding.text_color)); root.style.setProperty('--ybc-text', rgb(branding.text_color)); root.style.setProperty('--ybc-white', '255 255 255'); root.style.setProperty('--ybc-bg', '247 248 250'); root.style.setProperty('--ybc-border', '226 232 240'); root.style.setProperty('--ybc-table-header', '241 245 249'); root.style.setProperty('--ybc-muted', '71 85 105'); }, [branding]);
  useEffect(() => {
    if (!branding.favicon_url) return;
    let link = document.querySelector<HTMLLinkElement>("link[rel='icon']");
    if (!link) { link = document.createElement('link'); link.rel = 'icon'; document.head.appendChild(link); }
    link.href = assetUrl(branding.favicon_url) ?? link.href;
  }, [branding.favicon_url]);
  return <BrandingContext.Provider value={{ branding, refresh }}>{children}</BrandingContext.Provider>;
}

export const useBranding = () => useContext(BrandingContext);

export function assetUrl(url: string | null): string | null {
  if (!url) return null;
  return url.startsWith('http') ? url : `${API_URL.replace(/\/api\/?$/, '')}${url}`;
}

export function BrandMark({ variant = 'full', size = 'default', className = '' }: { variant?: 'full' | 'compact'; size?: 'default' | 'member' | 'header' | 'large'; className?: string }) {
  const { branding } = useBranding();
  const { resolvedMode } = useSiteTheme();
  const logo = assetUrl(resolvedMode === 'dark' ? (branding.dark_logo_url ?? branding.logo_url) : branding.logo_url);
  const markSize = size === 'large' ? 'h-36 w-36 text-3xl' : size === 'header' ? 'h-[76px] w-[76px] text-lg' : size === 'member' ? 'h-14 w-14 text-base' : 'h-10 w-10 text-sm';
  return <span className={`inline-flex min-w-0 items-center gap-3 ${className}`}><span className={`grid shrink-0 place-items-center overflow-hidden rounded-full border-2 border-ybc-yellow bg-ybc-red font-serif font-black tracking-tight text-white shadow-[0_6px_18px_rgba(200,16,46,.25)] ring-1 ring-black/5 dark:ring-white/10 ${markSize}`}>{logo ? <img src={logo} alt={`${branding.short_name} logo`} className="h-full w-full object-contain p-1" /> : <span aria-label={`${branding.short_name} text mark`}>{branding.short_name}</span>}</span>{variant === 'full' && <span className="min-w-0"><span className="block truncate font-serif text-base font-bold text-ybc-red dark:text-white">{branding.church_name}</span><span className="block truncate text-[9px] font-semibold uppercase tracking-[.18em] text-slate-400">{branding.platform_name}</span></span>}</span>;
}
