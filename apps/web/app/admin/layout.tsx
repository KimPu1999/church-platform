'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useState, type ReactNode } from 'react';
import { Activity, ArrowDownRight, ArrowUpRight, Banknote, Bell, BarChart3, BookOpen, CalendarDays, ChevronDown, FileText, Globe2, HandCoins, HeartHandshake, House, Image, Landmark, Layers3, Library, LogOut, Megaphone, Menu, MessageSquare, Package, Search, Settings, ShieldCheck, Users, UsersRound, WalletCards, X, BriefcaseBusiness, ClipboardList, Presentation, Monitor, Radio, Building2, type LucideIcon } from 'lucide-react';
import { AuthGuard, useAuth } from '@/components/auth';
import { BrandMark } from '@/components/branding';
import { apiFetch } from '@/lib/api';

type NavItem = { label: string; href: string; icon: LucideIcon };
type NavSection = { label?: string; items: NavItem[] };
const navSections: NavSection[] = [
  { items: [{ label: 'Dashboard', href: '/admin/dashboard', icon: House }] },
  { label: 'Church Management', items: [{ label: 'Members', href: '/admin/members', icon: Users }, { label: 'Membership Lifecycle', href: '/admin/membership', icon: Users }, { label: 'Ceremonies', href: '/admin/ceremonies', icon: CalendarDays }, { label: 'Digital Archive', href: '/admin/archive', icon: Library }, { label: 'Knowledge Base', href: '/admin/knowledge', icon: Search }, { label: 'Learning Academy', href: '/admin/academy', icon: BookOpen }, { label: 'Households', href: '/admin/families', icon: UsersRound }, { label: 'Fellowships', href: '/admin/fellowships', icon: Layers3 }, { label: 'Fellowship Years', href: '/admin/fellowships/years', icon: CalendarDays }, { label: 'Attendance', href: '/admin/attendance', icon: BarChart3 }, { label: 'Live Check-in', href: '/admin/attendance/live', icon: Activity }, { label: 'Attendance Reports', href: '/admin/attendance/reports', icon: FileText }, { label: 'Ministries', href: '/admin/ministries', icon: HandCoins }] },
  { label: 'Activities', items: [{ label: 'Announcements', href: '/admin/announcements', icon: Megaphone }, { label: 'Events', href: '/admin/events', icon: CalendarDays }, { label: 'Event Operations', href: '/admin/events/operations', icon: ClipboardList }, { label: 'Sermons', href: '/admin/sermons', icon: FileText }, { label: 'Gallery', href: '/admin/gallery', icon: Image }, { label: 'Prayer & Pastoral Care', href: '/admin/pastoral-care', icon: HeartHandshake }, { label: 'Christian Education', href: '/admin/education', icon: BookOpen }, { label: 'Church Library', href: '/admin/library', icon: Library }, { label: 'Communication Center', href: '/admin/communications', icon: MessageSquare }] },
  { label: 'Finance', items: [{ label: 'Finance Dashboard', href: '/admin/finance', icon: WalletCards }, { label: 'Giving Overview', href: '/admin/giving', icon: HandCoins }, { label: 'Income', href: '/admin/finance/income', icon: ArrowUpRight }, { label: 'Tithes', href: '/admin/finance/tithes', icon: HandCoins }, { label: 'Offerings', href: '/admin/finance/offerings', icon: Banknote }, { label: 'Donations', href: '/admin/finance/donations', icon: HandCoins }, { label: 'Expenses', href: '/admin/finance/expenses', icon: ArrowDownRight }, { label: 'Funds', href: '/admin/finance/funds', icon: Landmark }, { label: 'Budget Planning', href: '/admin/finance/budgets', icon: FileText }, { label: 'Approvals', href: '/admin/finance/approvals', icon: ShieldCheck }, { label: 'Chart of Accounts', href: '/admin/finance/accounts', icon: BookOpen }, { label: 'Banking & Reconciliation', href: '/admin/finance/reconciliation', icon: Landmark }, { label: 'Finance Reports', href: '/admin/finance/reports', icon: BarChart3 }] },
  { label: 'Church Office', items: [{ label: 'Visitors', href: '/admin/visits', icon: Users }, { label: 'CRM & Outreach', href: '/admin/crm', icon: HeartHandshake }, { label: 'Safeguarding', href: '/admin/safeguarding', icon: ShieldCheck }, { label: 'Welfare & Benevolence', href: '/admin/welfare', icon: HeartHandshake }, { label: 'Assets & Inventory', href: '/admin/assets', icon: Package }, { label: 'Contact Requests', href: '/admin/website/contact', icon: FileText }, { label: 'Applications', href: '/admin/members', icon: FileText }] },
  { label: 'Leadership & Operations', items: [{ label: 'HR & Workforce', href: '/admin/hr', icon: BriefcaseBusiness }, { label: 'Church Education', href: '/admin/education', icon: BookOpen }, { label: 'Ministries', href: '/admin/ministries', icon: HeartHandshake }, { label: 'Worship Planning', href: '/admin/worship', icon: Presentation }, { label: 'Worship Operations', href: '/admin/worship-planning', icon: Presentation }, { label: 'Production Studio', href: '/admin/production', icon: Radio }, { label: 'Digital Signage', href: '/admin/signage', icon: Monitor }, { label: 'Smart Campus', href: '/admin/campus', icon: Building2 }, { label: 'Documents & Archives', href: '/admin/documents', icon: ClipboardList }, { label: 'Governance', href: '/admin/governance', icon: Landmark }, { label: 'Mission & Outreach', href: '/admin/missions', icon: HeartHandshake }, { label: 'Executive Analytics', href: '/admin/analytics', icon: BarChart3 }] },
  { label: 'Website', items: [{ label: 'Website CMS', href: '/admin/website', icon: Globe2 }, { label: 'Branding', href: '/admin/website/branding', icon: Image }] },
  { label: 'Administration', items: [{ label: 'Users', href: '/admin/users', icon: Users }, { label: 'Roles & Permissions', href: '/admin/roles', icon: ShieldCheck }, { label: 'Security & MFA', href: '/admin/settings/mfa', icon: ShieldCheck }, { label: 'Audit Logs', href: '/admin/audit-logs', icon: FileText }, { label: 'Settings', href: '/admin/settings', icon: Settings }, { label: 'System Health', href: '/admin/system-health', icon: Activity }] },
];
type SearchResult = { id: number; title: string; type: string; href: string };
type NotificationRow = { id: number; type?: string; read_at?: string | null; data?: { title?: string; message?: string; body?: string } };
type NotificationResponse = { data: { data: NotificationRow[] }; unread_count: number };

export default function AdminLayout({ children }: { children: ReactNode }) {
  return <AuthGuard roles={['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer']}><AdminShell>{children}</AdminShell></AuthGuard>;
}

function AdminShell({ children }: { children: ReactNode }) {
  const [open, setOpen] = useState(false);
  const [profileOpen, setProfileOpen] = useState(false);
  const [notificationOpen, setNotificationOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<SearchResult[]>([]);
  const [notifications, setNotifications] = useState<NotificationRow[]>([]);
  const [unread, setUnread] = useState(0);
  const { user, logout } = useAuth();
  const pathname = usePathname();
  const router = useRouter();
  const activeHref = navSections.flatMap((section) => section.items).map((item) => item.href).filter((href) => pathname === href || (href !== '/admin/dashboard' && pathname.startsWith(`${href}/`))).sort((a, b) => b.length - a.length)[0];

  useEffect(() => {
    const timer = window.setTimeout(() => {
      if (query.trim().length < 2) { setResults([]); return; }
      void apiFetch<{ data: SearchResult[] }>(`/v1/admin/search?q=${encodeURIComponent(query)}`).then((response) => setResults(response.data)).catch(() => setResults([]));
    }, 250);
    return () => window.clearTimeout(timer);
  }, [query]);

  async function loadNotifications() {
    try {
      const response = await apiFetch<NotificationResponse>('/v1/account/notifications');
      setNotifications(response.data?.data ?? []);
      setUnread(response.unread_count ?? 0);
    } catch { /* The bell remains available while the API is offline. */ }
  }

  useEffect(() => { void loadNotifications(); }, []);

  useEffect(() => {
    document.body.style.overflow = open ? 'hidden' : '';
    return () => { document.body.style.overflow = ''; };
  }, [open]);

  async function markRead(id: number) {
    try {
      await apiFetch(`/v1/account/notifications/${id}/read`, { method: 'PATCH' });
      setNotifications((current) => current.map((item) => item.id === id ? { ...item, read_at: new Date().toISOString() } : item));
      setUnread((current) => Math.max(0, current - 1));
    } catch { /* Keep the notification unread when the request fails. */ }
  }

  async function signOut() { await logout(); router.replace('/login'); }

  return <div className="min-h-screen overflow-x-hidden bg-[#F1F2F3] dark:bg-ybc-black">
    <button className={`fixed inset-0 z-30 bg-black/30 md:hidden ${open ? 'block' : 'hidden'}`} aria-label="Close navigation" onClick={() => setOpen(false)} />
    <aside aria-label="Admin navigation" className={`fixed inset-y-0 left-0 z-40 flex w-[min(278px,88vw)] flex-col border-r border-[#D5D7DA] bg-white transition-transform duration-200 dark:border-slate-700 dark:bg-slate-900 ${open ? 'translate-x-0' : '-translate-x-full md:translate-x-0'}`}>
      <div className="border-b border-[#D5D7DA] px-5 pb-5 pt-6"><div className="flex justify-end md:hidden"><button aria-label="Close navigation" onClick={() => setOpen(false)}><X className="h-5 w-5 text-ybc-black" /></button></div><Link href="/admin/dashboard" onClick={() => setOpen(false)} className="flex flex-col items-center"><BrandMark variant="compact" size="large" /><span className="mt-4 text-center text-[25px] font-extrabold leading-[1.05] text-ybc-black dark:text-white">Yangon<br />Baptist Church</span><span className="mt-2 text-[10px] font-bold uppercase tracking-[.2em] text-ybc-muted">YBC Admin</span></Link></div>
      <nav className="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-5">{navSections.map((section, index) => <div key={section.label ?? `section-${index}`}>{section.label && <p className="mb-2 px-4 text-[10px] font-extrabold uppercase tracking-[.18em] text-ybc-muted">{section.label}</p>}{section.items.map(({ label, href, icon: Icon }) => { const active = activeHref === href; return <Link key={href} href={href} onClick={() => setOpen(false)} aria-current={active ? 'page' : undefined} className={`mb-1 flex min-h-[44px] items-center gap-4 rounded-lg px-4 text-[14px] font-semibold transition ${active ? 'bg-ybc-red text-white' : 'text-ybc-black hover:bg-[#F1F2F3] dark:text-slate-200 dark:hover:bg-slate-800'}`}><Icon className="h-5 w-5 shrink-0" />{label}</Link>; })}</div>)}</nav>
      <div className="border-t border-[#D5D7DA] p-4"><div className="flex items-center gap-3 rounded-lg bg-[#F1F2F3] p-3 dark:bg-slate-800"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ybc-red text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span><div className="min-w-0"><p className="truncate text-sm font-bold text-ybc-black dark:text-white">{user?.name ?? 'Administrator'}</p><p className="truncate text-xs text-ybc-muted">{user?.auth_role?.replaceAll('_', ' ') ?? 'Admin'}</p></div></div><button onClick={() => void signOut()} className="mt-3 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold text-ybc-black hover:bg-red-50 hover:text-ybc-red"><LogOut className="h-4 w-4" />Sign out</button></div>
    </aside>
    <div className="min-w-0 md:pl-[278px]"><header className="sticky top-0 z-20 flex h-[74px] min-w-0 items-center gap-2 border-b border-[#D5D7DA] bg-white px-3 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:gap-4 sm:px-6 lg:px-8">
      <button aria-label="Open navigation" aria-expanded={open} className="shrink-0 rounded-lg p-2 text-ybc-black md:hidden" onClick={() => setOpen(true)}><Menu className="h-5 w-5" /></button>
      <div className="relative min-w-0 flex-1"><div className="flex h-11 min-w-0 items-center gap-2 rounded-lg border border-[#D5D7DA] bg-[#F1F2F3] px-3 dark:bg-slate-800 sm:max-w-[650px] sm:gap-3 sm:px-4"><Search className="h-5 w-5 shrink-0 text-ybc-muted" /><input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search members, events..." className="min-w-0 flex-1 bg-transparent text-sm text-ybc-black outline-none placeholder:text-ybc-muted dark:text-white" /></div>{query.length > 1 && <div className="absolute left-0 top-14 z-50 w-[min(650px,calc(100vw-1.5rem))] overflow-hidden rounded-lg border border-[#D5D7DA] bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">{results.length ? results.map((result) => <Link key={`${result.type}-${result.id}`} href={result.href} onClick={() => setQuery('')} className="block border-b border-slate-100 px-4 py-3 hover:bg-[#F1F2F3] dark:border-slate-700 dark:hover:bg-slate-800"><p className="text-sm font-bold text-ybc-black dark:text-white">{result.title}</p><p className="mt-1 text-xs text-ybc-muted">{result.type}</p></Link>) : <p className="px-4 py-4 text-sm text-ybc-muted">No authorized records found.</p>}</div>}</div>
      <div className="ml-auto flex items-center gap-3"><div className="relative"><button type="button" onClick={() => { setNotificationOpen((current) => !current); setProfileOpen(false); }} aria-label="Notifications" className="relative rounded-lg p-2 text-ybc-black hover:bg-[#F1F2F3] dark:text-white dark:hover:bg-slate-800"><Bell className="h-5 w-5" />{unread > 0 && <span className="absolute right-0 top-0 grid min-h-4 min-w-4 place-items-center rounded-full bg-ybc-red px-1 text-[10px] font-bold text-white">{unread > 99 ? '99+' : unread}</span>}</button>{notificationOpen && <div className="absolute right-0 top-12 z-50 w-[330px] overflow-hidden rounded-lg border border-[#D5D7DA] bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900"><div className="flex items-center justify-between border-b border-[#D5D7DA] px-4 py-3"><p className="font-bold text-ybc-black dark:text-white">Notifications</p>{unread > 0 && <button type="button" onClick={() => void apiFetch('/v1/account/notifications/read-all', { method: 'PATCH' }).then(() => { setUnread(0); setNotifications((items) => items.map((item) => ({ ...item, read_at: new Date().toISOString() }))); })} className="text-xs font-bold text-ybc-red">Mark all read</button>}</div>{notifications.length ? <div className="max-h-80 overflow-y-auto">{notifications.slice(0, 8).map((item) => <button type="button" key={item.id} onClick={() => void markRead(item.id)} className={`block w-full border-b border-slate-100 px-4 py-3 text-left hover:bg-[#F1F2F3] dark:border-slate-700 dark:hover:bg-slate-800 ${item.read_at ? 'opacity-60' : ''}`}><p className="text-sm font-bold text-ybc-black dark:text-white">{item.data?.title ?? item.type ?? 'Church notification'}</p><p className="mt-1 text-xs text-ybc-muted">{item.data?.message ?? item.data?.body ?? 'Open to mark this notification as read.'}</p></button>)}</div> : <p className="px-4 py-8 text-center text-sm text-ybc-muted">You have no notifications.</p>}<Link href="/member/notifications" onClick={() => setNotificationOpen(false)} className="block border-t border-[#D5D7DA] px-4 py-3 text-center text-sm font-bold text-ybc-red">View all notifications</Link></div>}</div><span className="hidden h-8 border-l border-[#D5D7DA] sm:block" /><div className="relative"><button onClick={() => { setProfileOpen((value) => !value); setNotificationOpen(false); }} className="flex items-center gap-2 rounded-lg p-1 text-left hover:bg-[#F1F2F3] dark:hover:bg-slate-800"><span className="grid h-10 w-10 place-items-center rounded-full bg-ybc-red text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span><span className="hidden sm:block"><span className="block max-w-32 truncate text-sm font-bold text-ybc-black dark:text-white">{user?.name ?? 'Administrator'}</span><span className="block text-xs text-ybc-muted">YBC Admin</span></span><ChevronDown className="hidden h-4 w-4 text-ybc-black sm:block" /></button>{profileOpen && <div className="absolute right-0 top-14 z-50 w-48 rounded-lg border border-[#D5D7DA] bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-900"><Link href="/account/security" className="block rounded px-3 py-2 text-sm text-ybc-black hover:bg-[#F1F2F3] dark:text-white dark:hover:bg-slate-800">My Profile</Link><Link href="/account/security" className="block rounded px-3 py-2 text-sm text-ybc-black hover:bg-[#F1F2F3] dark:text-white dark:hover:bg-slate-800">Account Security</Link><Link href="/admin/settings/mfa" className="block rounded px-3 py-2 text-sm text-ybc-black hover:bg-[#F1F2F3] dark:text-white dark:hover:bg-slate-800">MFA Settings</Link><Link href="/admin/settings" className="block rounded px-3 py-2 text-sm text-ybc-black hover:bg-[#F1F2F3] dark:text-white dark:hover:bg-slate-800">Settings</Link><button onClick={() => void signOut()} className="w-full rounded px-3 py-2 text-left text-sm text-ybc-red hover:bg-red-50">Logout</button></div>}</div></div>
    </header>{children}</div>
  </div>;
}
