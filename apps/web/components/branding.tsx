'use client';

import { createContext, useContext, useEffect, useState, type ReactNode } from 'react';
import { apiFetch, API_URL } from '@/lib/api';
import { Branding, defaultBranding } from '@/lib/branding';
import { useTheme } from 'next-themes';

const BrandingContext = createContext<{ branding: Branding; refresh: () => Promise<void> }>({ branding: defaultBranding, refresh: async () => {} });

export function BrandingProvider({ children }: { children: ReactNode }) {
  const [branding, setBranding] = useState(defaultBranding);
  const refresh = async () => {
    try { const result = await apiFetch<{ data: { branding?: Branding } }>('/v1/public/church'); if (result.data.branding) setBranding({ ...defaultBranding, ...result.data.branding }); } catch { /* text fallback remains available while API is offline */ }
  };
  useEffect(() => { void refresh(); const handler = () => void refresh(); window.addEventListener('ybc:branding-updated', handler); return () => window.removeEventListener('ybc:branding-updated', handler); }, []);
  useEffect(() => { const root = document.documentElement; root.style.setProperty('--ybc-primary', branding.primary_color); root.style.setProperty('--ybc-secondary', branding.secondary_color); root.style.setProperty('--ybc-accent', branding.accent_color); root.style.setProperty('--ybc-background', branding.background_color); root.style.setProperty('--ybc-dark-background', branding.dark_background_color); }, [branding]);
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

export function BrandMark({ variant = 'full', className = '' }: { variant?: 'full' | 'compact'; className?: string }) {
  const { branding } = useBranding();
  const { resolvedTheme } = useTheme();
  const logo = assetUrl(resolvedTheme === 'dark' ? (branding.dark_logo_url ?? branding.logo_url) : branding.logo_url);
  return <span className={`inline-flex items-center gap-3 ${className}`}><span className="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-full border-2 border-ybc-gold bg-ybc-burgundy text-sm font-black tracking-tight text-white shadow-md shadow-ybc-burgundy/20">{logo ? <img src={logo} alt="" className="h-full w-full object-contain" /> : branding.short_name}</span>{variant === 'full' && <span><span className="block font-serif text-base font-bold text-ybc-burgundy dark:text-white">{branding.church_name}</span><span className="block text-[9px] font-semibold uppercase tracking-[.18em] text-slate-400">{branding.platform_name}</span></span>}</span>;
}
