'use client';

import { createContext, FormEvent, ReactNode, useContext, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { apiFetch } from '@/lib/api';

export type AuthUser = { id: number; name: string; email: string; auth_role: string; account_status: string; email_verified_at?: string | null; roles?: { slug: string }[] };
type AuthContextValue = { user: AuthUser | null; loading: boolean; refresh: () => Promise<void>; logout: () => Promise<void> };
const AuthContext = createContext<AuthContextValue>({ user: null, loading: true, refresh: async () => {}, logout: async () => {} });

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null); const [loading, setLoading] = useState(true);
  const refresh = async () => { try { const result = await apiFetch<{ user: AuthUser }>('/v1/auth/me'); setUser(result.user); } catch { setUser(null); } finally { setLoading(false); } };
  useEffect(() => { void refresh(); const expire = () => setUser(null); window.addEventListener('church:session-expired', expire); return () => window.removeEventListener('church:session-expired', expire); }, []);
  const logout = async () => { await apiFetch('/v1/auth/logout', { method: 'POST' }).catch(() => undefined); setUser(null); };
  return <AuthContext.Provider value={{ user, loading, refresh, logout }}>{children}</AuthContext.Provider>;
}
export const useAuth = () => useContext(AuthContext);

export function AuthCard({ title, description, children }: { title: string; description?: string; children: ReactNode }) { return <main className="flex min-h-[calc(100vh-74px)] items-center justify-center bg-[linear-gradient(120deg,#102a43,#243b53)] px-5 py-16"><div className="w-full max-w-md rounded-3xl border border-white/20 bg-ivory p-8 shadow-2xl dark:bg-slate-900"><div className="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-gold text-lg text-white">✦</div><h1 className="mt-6 text-center font-serif text-3xl font-bold text-navy dark:text-white">{title}</h1>{description && <p className="mt-3 text-center text-sm leading-6 text-slate-500 dark:text-slate-300">{description}</p>}{children}</div></main>; }
export function Field({ label, ...props }: React.InputHTMLAttributes<HTMLInputElement> & { label: string }) { return <label className="block text-sm font-semibold text-navy dark:text-white">{label}<input {...props} className="mt-2 w-full rounded-xl border border-[#e7e1d5] bg-white px-4 py-3 font-normal outline-none transition focus:border-gold focus:ring-2 focus:ring-gold/20 dark:border-slate-700 dark:bg-slate-800" /></label>; }
export function AuthGuard({ children, roles }: { children: ReactNode; roles?: string[] }) { const { user, loading } = useAuth(); const router = useRouter(); useEffect(() => { if (!loading && !user) router.replace(`/login?next=${encodeURIComponent(typeof window !== 'undefined' ? window.location.pathname : '/')}`); if (!loading && user && roles && !roles.includes(user.auth_role)) router.replace('/forbidden'); }, [loading, user, roles, router]); if (loading || !user) return <main className="grid min-h-screen place-items-center bg-ivory"><div className="h-10 w-10 animate-pulse rounded-full bg-gold/30" /></main>; return <>{children}</>; }
export function submitForm(event: FormEvent<HTMLFormElement>, callback: (data: Record<string, FormDataEntryValue>) => Promise<void>) { event.preventDefault(); const data = Object.fromEntries(new FormData(event.currentTarget).entries()); return callback(data); }
