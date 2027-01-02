'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import {
  Activity, ArrowDownRight, ArrowUpRight, Banknote, Bell, BarChart3, BookOpen,
  Building2, CalendarDays, ChevronDown, ChevronRight, ClipboardList, FileText,
  Globe2, HandCoins, HeartHandshake, House, Image, Landmark, Layers3, Library,
  KeyRound, LogOut, Megaphone, MessageSquare, Moon, Package, PanelLeftClose, PanelLeftOpen,
  Presentation, Radio, Search, Settings, ShieldCheck, Sun, Users, UsersRound,
  UserRoundCheck, WalletCards, X, BriefcaseBusiness, Monitor, type LucideIcon,
} from 'lucide-react';
import { useAuth } from '@/components/auth';
import { BrandMark } from '@/components/branding';
import { apiFetch } from '@/lib/api';
import { useSiteTheme, type ThemeMode } from '@/components/theme-provider';

type NavItem = { label: string; href: string; icon: LucideIcon };
type NavSection = { label?: string; items: NavItem[] };

const navSections: NavSection[] = [
  { items: [{ label: 'Dashboard', href: '/admin/dashboard', icon: House }] },
  { label: 'Church Management', items: [
    ['Members', '/admin/members', Users], ['Membership Lifecycle', '/admin/membership', Users], ['Ceremonies', '/admin/ceremonies', CalendarDays], ['Digital Archive', '/admin/archive', Library], ['Knowledge Base', '/admin/knowledge', Search], ['Learning Academy', '/admin/academy', BookOpen],
    ['Households', '/admin/families', UsersRound], ['Fellowships', '/admin/fellowships', Layers3], ['Fellowship Years', '/admin/fellowships/years', CalendarDays],
    ['Attendance', '/admin/attendance', BarChart3], ['Live Check-in', '/admin/attendance/live', Activity], ['Attendance Reports', '/admin/attendance/reports', FileText], ['Ministries', '/admin/ministries', HandCoins], ['Ministry Dashboard', '/admin/ministries/dashboard', HeartHandshake],
  ].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Activities', items: [
    ['Announcements', '/admin/announcements', Megaphone], ['Events', '/admin/events', CalendarDays], ['Event Operations', '/admin/events/operations', ClipboardList], ['Sermons', '/admin/sermons', FileText], ['Gallery', '/admin/gallery', Image], ['Prayer & Pastoral Care', '/admin/pastoral-care', HeartHandshake], ['Christian Education', '/admin/education', BookOpen], ['Church Library', '/admin/library', Library], ['Communication Center', '/admin/communications', MessageSquare],
  ].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Finance', items: [
    ['Finance Dashboard', '/admin/finance', WalletCards], ['Giving Overview', '/admin/giving', HandCoins], ['Income', '/admin/finance/income', ArrowUpRight], ['Tithes', '/admin/finance/tithes', HandCoins], ['Offerings', '/admin/finance/offerings', Banknote], ['Donations', '/admin/finance/donations', HandCoins], ['Expenses', '/admin/finance/expenses', ArrowDownRight], ['Funds', '/admin/finance/funds', Landmark], ['Budget Planning', '/admin/finance/budgets', FileText], ['Approvals', '/admin/finance/approvals', ShieldCheck], ['Chart of Accounts', '/admin/finance/accounts', BookOpen], ['Banking & Reconciliation', '/admin/finance/reconciliation', Landmark], ['Finance Reports', '/admin/finance/reports', BarChart3],
  ].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Church Office', items: [
    ['Visitors', '/admin/visits', Users], ['CRM & Outreach', '/admin/crm', HeartHandshake], ['Volunteer Management', '/admin/volunteers', Users], ['Safeguarding', '/admin/safeguarding', ShieldCheck], ['Welfare & Benevolence', '/admin/welfare', HeartHandshake], ['Facilities & Assets', '/admin/facilities', Building2], ['Assets & Inventory', '/admin/assets', Package], ['Contact Requests', '/admin/website/contact', FileText],
  ].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Leadership & Operations', items: [
    ['HR & Workforce', '/admin/hr', BriefcaseBusiness], ['Church Education', '/admin/education', BookOpen], ['Worship Planning', '/admin/worship', Presentation], ['Worship Operations', '/admin/worship-planning', Presentation], ['Media & Livestream', '/media', Radio], ['Production Studio', '/admin/production', Radio], ['Digital Signage', '/admin/signage', Monitor], ['Smart Campus', '/admin/campus', Building2], ['Documents & Archives', '/admin/documents', ClipboardList], ['Governance', '/admin/governance', Landmark], ['Mission & Outreach', '/admin/missions', HeartHandshake], ['Executive Analytics', '/admin/analytics', BarChart3], ['Launch Readiness', '/admin/launch', ClipboardList],
  ].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Website', items: [['Website CMS', '/admin/website', Globe2], ['Branding', '/admin/website/branding', Image]].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
  { label: 'Administration', items: [['Users', '/admin/users', Users], ['Roles & Permissions', '/admin/roles', ShieldCheck], ['Security & Access', '/admin/security', ShieldCheck], ['Security Accounts', '/admin/security/accounts', Users], ['Invitations', '/admin/security/invitations', UserRoundCheck], ['Service Accounts', '/admin/security/service-accounts', KeyRound], ['Security & MFA', '/admin/settings/mfa', ShieldCheck], ['Audit Logs', '/admin/audit-logs', FileText], ['Settings', '/admin/settings', Settings], ['System Health', '/admin/system-health', Activity]].map(([label, href, icon]) => ({ label: label as string, href: href as string, icon: icon as LucideIcon })) },
];

type SearchResult = { id: number; title: string; type: string; href: string };
type NotificationRow = { id: number; type?: string; read_at?: string | null; data?: { title?: string; message?: string; body?: string } };

export function AdminShell({ children }: { children: ReactNode }) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [collapsed, setCollapsed] = useState(false);
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<SearchResult[]>([]);
  const [profileOpen, setProfileOpen] = useState(false);
  const [notificationOpen, setNotificationOpen] = useState(false);
  const [notifications, setNotifications] = useState<NotificationRow[]>([]);
  const [unread, setUnread] = useState(0);
  const [mounted, setMounted] = useState(false);
  const { user, logout } = useAuth();
  const pathname = usePathname();
  const router = useRouter();
  const { mode, resolvedMode, setMode } = useSiteTheme();
  const setTheme = (_next: ThemeMode) => setMode(mode === 'light' ? 'system' : mode === 'system' ? 'dark' : 'light');

  const activeHref = navSections.flatMap((section) => section.items).map((item) => item.href)
    .filter((href) => pathname === href || (href !== '/admin/dashboard' && pathname.startsWith(`${href}/`)))
    .sort((a, b) => b.length - a.length)[0];
  const pageTitle = useMemo(() => navSections.flatMap((section) => section.items).find((item) => item.href === activeHref)?.label ?? 'Administration', [activeHref]);
  const dark = mounted && resolvedMode === 'dark';

  useEffect(() => { setMounted(true); setCollapsed(window.localStorage.getItem('ybc-admin-sidebar-collapsed') === 'true'); }, []);
  useEffect(() => { if (mounted) window.localStorage.setItem('ybc-admin-sidebar-collapsed', String(collapsed)); }, [collapsed, mounted]);
  useEffect(() => {
    const timer = window.setTimeout(() => {
      if (query.trim().length < 2) { setResults([]); return; }
      void apiFetch<{ data: SearchResult[] }>(`/v1/admin/search?q=${encodeURIComponent(query)}`).then((response) => setResults(response.data ?? [])).catch(() => setResults([]));
    }, 250);
    return () => window.clearTimeout(timer);
  }, [query]);
  useEffect(() => { void apiFetch<{ data?: { data?: NotificationRow[] }; unread_count?: number }>('/v1/account/notifications').then((response) => { setNotifications(response.data?.data ?? []); setUnread(response.unread_count ?? 0); }).catch(() => undefined); }, []);
  useEffect(() => { document.body.style.overflow = mobileOpen ? 'hidden' : ''; return () => { document.body.style.overflow = ''; }; }, [mobileOpen]);

  async function signOut() { await logout(); router.replace('/login'); }
  async function markRead(id: number) {
    try {
      await apiFetch(`/v1/account/notifications/${id}/read`, { method: 'PATCH' });
      setNotifications((items) => items.map((item) => item.id === id ? { ...item, read_at: new Date().toISOString() } : item));
      setUnread((value) => Math.max(value - 1, 0));
    } catch { /* Keep the item unread when the API is unavailable. */ }
  }

  return (
    <div className="min-h-screen bg-[var(--site-bg)] text-[var(--site-text)]">
      <button className={`fixed inset-0 z-30 bg-black/50 lg:hidden ${mobileOpen ? 'block' : 'hidden'}`} aria-label="Close navigation" onClick={() => setMobileOpen(false)} />
      <aside className={`fixed inset-y-0 left-0 z-40 flex flex-col border-r border-[#2B3A50] bg-[#101827] text-white transition-all duration-200 ${collapsed ? 'w-[76px]' : 'w-[264px]'} ${mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}`}>
        <div className="flex h-[92px] shrink-0 items-center border-b border-white/10 px-3">
          <Link href="/admin/dashboard" onClick={() => setMobileOpen(false)} className={`flex min-w-0 items-center ${collapsed ? 'justify-center' : 'gap-3 px-2'}`}>
            <BrandMark variant="compact" size={collapsed ? 'default' : 'header'} />
            <span className={`${collapsed ? 'hidden' : 'block'} min-w-0 max-w-[140px]`}><span className="block whitespace-normal font-serif text-[15px] font-bold leading-tight">Yangon Baptist Church</span><span className="mt-1 block whitespace-nowrap text-[10px] font-bold uppercase tracking-[.16em] text-[#FFD000]">Admin Workspace</span></span>
          </Link>
          <button className="ml-auto rounded-lg p-2 text-slate-300 hover:bg-white/10 lg:hidden" onClick={() => setMobileOpen(false)} aria-label="Close navigation"><X className="h-4 w-4" /></button>
        </div>
        <nav className="min-h-0 flex-1 overflow-y-auto px-3 py-4">
          {navSections.map((section, index) => <div key={section.label ?? `section-${index}`} className="mb-5">
            {section.label && !collapsed && <p className="mb-2 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-[#AAB8CC]">{section.label}</p>}
            {section.items.map(({ label, href, icon: Icon }) => { const active = activeHref === href; return <Link key={href} title={collapsed ? label : undefined} onClick={() => setMobileOpen(false)} aria-current={active ? 'page' : undefined} href={href} className={`group relative mb-1 flex h-10 items-center rounded-lg text-[13px] font-semibold transition-all duration-150 ${collapsed ? 'justify-center px-0' : 'gap-3 px-3'} ${active ? 'bg-[#C8102E] text-white shadow-[0_6px_18px_rgba(200,16,46,.22)]' : 'text-[#D5DEEA] hover:bg-[#1B2A40] hover:text-white'}`}><Icon strokeWidth={1.8} className="h-[19px] w-[19px] shrink-0 transition-transform duration-150 group-hover:scale-105" />{!collapsed && <span className="truncate">{label}</span>}{active && !collapsed && <span className="absolute right-2 h-1.5 w-1.5 rounded-full bg-[#FFD000]" />}</Link>; })}
          </div>)}
        </nav>
        <div className="shrink-0 border-t border-white/10 p-3"><div className={`flex items-center rounded-lg bg-[#141F30] p-2 ${collapsed ? 'justify-center' : 'gap-2'}`}><span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#C8102E] text-sm font-bold">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span>{!collapsed && <div className="min-w-0"><p className="truncate text-xs font-bold">{user?.name ?? 'Administrator'}</p><p className="truncate text-[10px] text-[#AAB8CC]">{user?.auth_role?.replaceAll('_', ' ') ?? 'Admin'}</p></div>}</div><button onClick={() => void signOut()} title={collapsed ? 'Sign out' : undefined} className={`mt-2 flex h-9 w-full items-center rounded-lg text-xs font-semibold text-[#AAB8CC] hover:bg-white/10 hover:text-white ${collapsed ? 'justify-center' : 'gap-3 px-3'}`}><LogOut className="h-4 w-4" />{!collapsed && 'Sign out'}</button></div>
      </aside>
      <div className={`min-w-0 transition-[padding] duration-200 ${collapsed ? 'lg:pl-[76px]' : 'lg:pl-[264px]'}`}>
        <header className="sticky top-0 z-20 flex h-[72px] items-center gap-3 border-b border-[#E2E8F0] bg-white/95 px-4 shadow-sm backdrop-blur dark:border-[#2B3A50] dark:bg-[#141F30]/95 sm:px-6">
          <button className="rounded-lg p-2 text-[#172033] hover:bg-[#F5F7FB] dark:text-white dark:hover:bg-white/10" aria-label="Toggle sidebar" onClick={() => { if (window.innerWidth < 1024) setMobileOpen(true); else setCollapsed((value) => !value); }}>{collapsed ? <PanelLeftOpen className="h-5 w-5" /> : <PanelLeftClose className="h-5 w-5" />}</button>
          <div className="hidden min-w-[190px] items-center gap-2 text-sm md:flex"><Link href="/admin/dashboard" className="text-slate-400 hover:text-[#C8102E]">Admin</Link><ChevronRight className="h-4 w-4 text-slate-300" /><span className="font-semibold dark:text-white">{pageTitle}</span></div>
          <div className="relative min-w-0 flex-1"><div className="flex h-10 max-w-[560px] items-center gap-2 rounded-lg border border-[#E2E8F0] bg-[#F5F7FB] px-3 dark:border-[#2B3A50] dark:bg-[#0B1220]"><Search className="h-4 w-4 shrink-0 text-slate-400" /><input value={query} onChange={(event) => setQuery(event.target.value)} onKeyDown={(event) => { if (event.key === 'Escape') { setQuery(''); setResults([]); } }} placeholder="Search authorized records..." className="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-slate-400" /><kbd className="hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] text-slate-400 dark:border-slate-700 dark:bg-[#141F30] sm:block">⌘ K</kbd></div>{query.length > 1 && <div className="absolute left-0 top-12 z-50 w-[min(560px,calc(100vw-2rem))] overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-2xl dark:border-[#2B3A50] dark:bg-[#141F30]">{results.length ? results.map((item) => <Link key={`${item.type}-${item.id}`} href={item.href} onClick={() => { setQuery(''); setResults([]); }} className="block border-b border-slate-100 px-4 py-3 hover:bg-[#F5F7FB] dark:border-slate-800 dark:hover:bg-white/5"><p className="text-sm font-semibold">{item.title}</p><p className="mt-1 text-xs text-slate-500">{item.type}</p></Link>) : <p className="px-4 py-5 text-center text-sm text-slate-500">No authorized records found.</p>}</div>}</div>
          <div className="ml-auto flex items-center gap-1.5"><button aria-label="Toggle theme" title="Toggle theme" onClick={() => setTheme(dark ? 'light' : 'dark')} className="rounded-lg p-2 text-slate-500 hover:bg-[#F5F7FB] dark:hover:bg-white/10">{dark ? <Sun className="h-[18px] w-[18px]" /> : <Moon className="h-[18px] w-[18px]" />}</button><div className="relative"><button aria-label="Notifications" onClick={() => { setNotificationOpen((value) => !value); setProfileOpen(false); }} className="relative rounded-lg p-2 text-slate-500 hover:bg-[#F5F7FB] dark:hover:bg-white/10"><Bell className="h-[18px] w-[18px]" />{unread > 0 && <span className="absolute right-0 top-0 grid min-h-4 min-w-4 place-items-center rounded-full bg-[#C8102E] px-1 text-[9px] font-bold text-white">{unread > 99 ? '99+' : unread}</span>}</button>{notificationOpen && <div className="absolute right-0 top-11 z-50 w-[330px] overflow-hidden rounded-xl border border-[#E2E8F0] bg-white shadow-2xl dark:border-[#2B3A50] dark:bg-[#141F30]"><div className="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3 dark:border-[#2B3A50]"><p className="text-sm font-bold">Notifications</p>{unread > 0 && <button onClick={() => void apiFetch('/v1/account/notifications/read-all', { method: 'PATCH' }).then(() => { setUnread(0); setNotifications((items) => items.map((item) => ({ ...item, read_at: new Date().toISOString() }))); })} className="text-xs font-bold text-[#C8102E]">Mark all read</button>}</div>{notifications.length ? <div className="max-h-80 overflow-y-auto">{notifications.slice(0, 8).map((item) => <button key={item.id} onClick={() => void markRead(item.id)} className={`block w-full border-b border-slate-100 px-4 py-3 text-left text-sm dark:border-[#2B3A50] ${item.read_at ? 'opacity-60' : ''}`}><p className="font-semibold">{item.data?.title ?? item.type ?? 'Church notification'}</p><p className="mt-1 text-xs text-slate-500">{item.data?.message ?? item.data?.body ?? 'Open to mark as read.'}</p></button>)}</div> : <p className="px-4 py-8 text-center text-sm text-slate-500">No notifications.</p>}<Link href="/member/notifications" className="block border-t border-[#E2E8F0] px-4 py-3 text-center text-xs font-bold text-[#C8102E] dark:border-[#2B3A50]">View all</Link></div>}</div><span className="hidden h-7 border-l border-[#E2E8F0] dark:border-[#2B3A50] sm:block" /><div className="relative"><button onClick={() => { setProfileOpen((value) => !value); setNotificationOpen(false); }} className="flex items-center gap-2 rounded-lg p-1.5 text-left hover:bg-[#F5F7FB] dark:hover:bg-white/10"><span className="grid h-9 w-9 place-items-center rounded-full bg-[#C8102E] text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span><span className="hidden max-w-36 sm:block"><span className="block truncate text-xs font-bold">{user?.name ?? 'Administrator'}</span><span className="block truncate text-[10px] text-slate-500">{user?.auth_role?.replaceAll('_', ' ') ?? 'Admin'}</span></span><ChevronDown className="hidden h-4 w-4 text-slate-400 sm:block" /></button>{profileOpen && <div className="absolute right-0 top-12 z-50 w-52 overflow-hidden rounded-xl border border-[#E2E8F0] bg-white p-2 shadow-2xl dark:border-[#2B3A50] dark:bg-[#141F30]"><div className="border-b border-[#E2E8F0] px-3 py-2 dark:border-[#2B3A50]"><p className="truncate text-sm font-bold">{user?.name}</p><p className="truncate text-xs text-slate-500">{user?.email}</p></div><Link href="/account/security" className="mt-1 block rounded-lg px-3 py-2 text-sm hover:bg-[#F5F7FB] dark:hover:bg-white/5">My Profile</Link><Link href="/admin/settings" className="block rounded-lg px-3 py-2 text-sm hover:bg-[#F5F7FB] dark:hover:bg-white/5">Account Settings</Link><button onClick={() => void signOut()} className="mt-1 w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-[#C8102E] hover:bg-red-50 dark:hover:bg-red-950/30">Logout</button></div>}</div></div>
        </header>
        <main>{children}</main>
      </div>
    </div>
  );
}
