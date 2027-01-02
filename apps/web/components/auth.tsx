'use client';

import { createContext, FormEvent, ReactNode, useContext, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { apiFetch } from '@/lib/api';
import { BrandMark, assetUrl, useBranding } from '@/components/branding';

export type AuthUser = { id: number; name: string; email: string; auth_role: string; role?: string | null; account_status: string; email_verified_at?: string | null; roles?: { slug: string }[] };
type WorkspaceStatus = 'idle' | 'loaded' | 'unavailable';
type AuthContextValue = { user: AuthUser | null; loading: boolean; workspaces: string[]; workspaceStatus: WorkspaceStatus; refresh: () => Promise<void>; logout: () => Promise<void> };
const AuthContext = createContext<AuthContextValue>({ user: null, loading: true, workspaces: [], workspaceStatus: 'idle', refresh: async () => {}, logout: async () => {} });

const legacyRoleMap: Record<string, string> = { admin: 'church_admin', editor: 'media_admin', viewer: 'church_member' };

/** Keep client-side route checks aligned with User::hasRole() on the API. */
export function effectiveRoles(user: AuthUser | null): Set<string> {
  if (!user) return new Set();
  const roles = new Set([user.auth_role, ...(user.roles ?? []).map((role) => role.slug)]);
  if (user.role) roles.add(user.role);
  if (user.auth_role === 'church_member' && user.role && legacyRoleMap[user.role]) roles.add(legacyRoleMap[user.role]);
  return roles;
}

export function hasAuthRole(user: AuthUser | null, allowedRoles: string[]): boolean {
  const roles = effectiveRoles(user);
  return allowedRoles.some((role) => roles.has(role));
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null); const [workspaces, setWorkspaces] = useState<string[]>([]); const [workspaceStatus, setWorkspaceStatus] = useState<WorkspaceStatus>('idle'); const [loading, setLoading] = useState(true);
  const refresh = async () => {
    setLoading(true);
    try {
      const result = await apiFetch<{ user: AuthUser }>('/v1/auth/me');
      setUser(result.user);
      try {
        const workspaceResult = await apiFetch<{ data: { key: string }[] }>('/v1/auth/workspaces');
        setWorkspaces((workspaceResult.data ?? []).map((workspace) => workspace.key));
        setWorkspaceStatus('loaded');
      } catch {
        setWorkspaces([]);
        setWorkspaceStatus('unavailable');
      }
    } catch {
      setUser(null);
      setWorkspaces([]);
      setWorkspaceStatus('unavailable');
    } finally { setLoading(false); }
  };
  useEffect(() => { void refresh(); const expire = () => { setUser(null); setWorkspaces([]); setWorkspaceStatus('unavailable'); }; window.addEventListener('church:session-expired', expire); return () => window.removeEventListener('church:session-expired', expire); }, []);
  const logout = async () => { await apiFetch('/v1/auth/logout', { method: 'POST' }).catch(() => undefined); setUser(null); setWorkspaces([]); setWorkspaceStatus('unavailable'); };
  return <AuthContext.Provider value={{ user, loading, workspaces, workspaceStatus, refresh, logout }}>{children}</AuthContext.Provider>;
}
export const useAuth = () => useContext(AuthContext);

export function AuthCard({ title, description, children }: { title: string; description?: string; children: ReactNode }) { const { branding } = useBranding(); const background = assetUrl(branding.login_background_url); return <main className="flex min-h-[calc(100vh-74px)] items-center justify-center bg-ybc-secondary px-5 py-16" style={background ? { backgroundImage: `linear-gradient(rgb(var(--ybc-red-hover) / .88),rgb(var(--ybc-red-hover) / .88)),url(${background})`, backgroundSize: 'cover', backgroundPosition: 'center' } : undefined}><div className="w-full max-w-md rounded-3xl border border-white/20 bg-ybc-ivory p-8 shadow-2xl dark:bg-slate-900"><div className="flex justify-center"><BrandMark variant="compact" size="member" /></div><h1 className="mt-6 text-center font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{title}</h1>{description && <p className="mt-3 text-center text-sm leading-6 text-slate-500 dark:text-slate-300">{description}</p>}{children}</div></main>; }
export function Field({ label, ...props }: React.InputHTMLAttributes<HTMLInputElement> & { label: string }) { return <label className="block text-sm font-semibold text-ybc-burgundy dark:text-white">{label}<input {...props} className="mt-2 w-full rounded-xl border border-[#e7e1d5] bg-white px-4 py-3 font-normal outline-none transition focus:border-ybc-gold focus:ring-2 focus:ring-ybc-gold/20 dark:border-slate-700 dark:bg-slate-800" /></label>; }
export function AuthGuard({ children, roles, workspace }: { children: ReactNode; roles?: string[]; workspace?: string }) {
  const { user, loading, workspaces } = useAuth();
  const router = useRouter();
  const [redirecting, setRedirecting] = useState(false);
  const authorized = Boolean(user && (workspace ? (workspaces.includes(workspace) || Boolean(roles && hasAuthRole(user, roles))) : (!roles || hasAuthRole(user, roles))));
  useEffect(() => {
    if (loading || redirecting) return;
    if (!user) {
      setRedirecting(true);
      const path = typeof window !== 'undefined' ? `${window.location.pathname}${window.location.search}` : '/member/dashboard';
      const loginPath = path.startsWith('/member') ? '/member/login' : '/login';
      router.replace(`${loginPath}?next=${encodeURIComponent(path)}`);
      return;
    }
    if (!authorized) {
      setRedirecting(true);
      router.replace('/forbidden');
    }
  }, [authorized, loading, redirecting, user, router]);
  if (loading || !user || redirecting) return <main className="grid min-h-screen place-items-center bg-ybc-ivory"><div className="h-10 w-10 animate-pulse rounded-full bg-ybc-gold/30" /></main>;
  if (!authorized) return null;
  return <>{children}</>;
}
export function submitForm(event: FormEvent<HTMLFormElement>, callback: (data: Record<string, FormDataEntryValue>) => Promise<void>) { event.preventDefault(); const data = Object.fromEntries(new FormData(event.currentTarget).entries()); return callback(data); }
