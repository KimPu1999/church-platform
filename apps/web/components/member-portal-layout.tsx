'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react';
import {
  Bell, BookOpen, Calendar, CalendarDays, ChevronDown, ClipboardList, FolderOpen, GraduationCap, HandHeart, Heart, HeartHandshake,
  House, IdCard, Layers3, Library, LogOut, Menu, PanelLeftClose, PanelLeftOpen, Search, Settings, Sprout, UserRound, UsersRound, X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { useAuth } from '@/components/auth';
import { BrandMark } from '@/components/branding';
import { useSiteTheme } from '@/components/theme-provider';

type NavItem = { label: string; href: string; icon: LucideIcon };
type NavGroup = { label: string; items: NavItem[] };

const groups: NavGroup[] = [
  { label: 'Main', items: [
    { label: 'Dashboard', href: '/member/dashboard', icon: House }, { label: 'My Profile', href: '/member/profile', icon: UserRound },
    { label: 'Membership ID', href: '/member/digital-id', icon: IdCard }, { label: 'My Family', href: '/member/family', icon: UsersRound },
  ] },
  { label: 'Church Life', items: [
    { label: 'My Fellowship', href: '/member/fellowship', icon: Layers3 }, { label: 'My Ministries', href: '/member/ministries', icon: HeartHandshake },
    { label: 'Church Events', href: '/member/events', icon: CalendarDays }, { label: 'My Calendar', href: '/member/events/registered', icon: Calendar },
    { label: 'Worship Schedule', href: '/worship/schedule', icon: BookOpen },
  ] },
  { label: 'Learning', items: [
    { label: 'Bible Courses', href: '/education/courses', icon: GraduationCap }, { label: 'Sunday School', href: '/education/sunday-school', icon: BookOpen },
    { label: 'Discipleship', href: '/member/discipleship', icon: Sprout }, { label: 'Learning Resources', href: '/member/library', icon: Library },
  ] },
  { label: 'Spiritual Care', items: [
    { label: 'Prayer Requests', href: '/member/prayer-requests', icon: Heart }, { label: 'Prayer Meetings', href: '/member/prayer', icon: HandHeart },
    { label: 'Pastoral Support', href: '/member/pastoral-care', icon: HeartHandshake },
  ] },
  { label: 'Personal', items: [
    { label: 'My Documents', href: '/member/archive', icon: FolderOpen }, { label: 'Notifications', href: '/member/notifications', icon: Bell },
    { label: 'Account Settings', href: '/member/settings', icon: Settings },
  ] },
  { label: 'Giving', items: [
    { label: 'My Giving', href: '/member/contributions', icon: HeartHandshake }, { label: 'Giving Receipts', href: '/member/contributions/receipts', icon: ClipboardList },
  ] },
];

const mobileLinks: NavItem[] = [
  { label: 'Home', href: '/member/dashboard', icon: House }, { label: 'Events', href: '/member/events', icon: CalendarDays },
  { label: 'Prayer', href: '/member/prayer-requests', icon: Heart }, { label: 'Alerts', href: '/member/notifications', icon: Bell }, { label: 'Profile', href: '/member/profile', icon: UserRound },
];

function isActive(pathname: string, href: string) { return pathname === href || (href !== '/member/dashboard' && pathname.startsWith(`${href}/`)); }

export function MemberPortalLayout({ children }: { children: ReactNode }) {
  const pathname = usePathname(); const router = useRouter(); const { user, logout } = useAuth(); const { mode, setMode } = useSiteTheme(); const theme = mode; const setTheme = setMode;
  const [open, setOpen] = useState(false); const [collapsed, setCollapsed] = useState(false); const [profileOpen, setProfileOpen] = useState(false); const [search, setSearch] = useState(''); const [unread, setUnread] = useState(0); const [language, setLanguage] = useState<'en' | 'my'>('en');
  const [expanded, setExpanded] = useState<Record<string, boolean>>(() => Object.fromEntries(groups.map((group) => [group.label, true]))); const closeButtonRef = useRef<HTMLButtonElement>(null); const profileRef = useRef<HTMLDivElement>(null);

  useEffect(() => { let active = true; void apiFetch<{ unread_count?: number; data?: { unread_count?: number } }>('/v1/account/notifications').then((response) => { if (active) setUnread(response.unread_count ?? response.data?.unread_count ?? 0); }).catch(() => undefined); void apiFetch<{ data?: { language?: 'en' | 'my' } }>('/v1/member/settings').then((response) => { if (active && response.data?.language) setLanguage(response.data.language); }).catch(() => undefined); return () => { active = false; }; }, []);
  useEffect(() => { if (!open) return; closeButtonRef.current?.focus(); const onKeyDown = (event: KeyboardEvent) => { if (event.key === 'Escape') setOpen(false); }; const previousOverflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; window.addEventListener('keydown', onKeyDown); return () => { document.body.style.overflow = previousOverflow; window.removeEventListener('keydown', onKeyDown); }; }, [open]);
  useEffect(() => { const onPointerDown = (event: PointerEvent) => { if (profileRef.current && !profileRef.current.contains(event.target as Node)) setProfileOpen(false); }; document.addEventListener('pointerdown', onPointerDown); return () => document.removeEventListener('pointerdown', onPointerDown); }, []);

  const current = useMemo(() => groups.flatMap((group) => group.items).find((item) => isActive(pathname, item.href)), [pathname]); const currentTitle = current?.label ?? 'Member Portal'; const close = () => setOpen(false);
  function submitSearch(event: FormEvent<HTMLFormElement>) { event.preventDefault(); const value = search.trim(); if (value.length >= 2) router.push(`/member/search?q=${encodeURIComponent(value)}`); }
  async function changeLanguage(next: 'en' | 'my') { setLanguage(next); await apiFetch('/v1/member/settings', { method: 'PATCH', body: JSON.stringify({ language: next }) }).catch(() => undefined); }
  async function signOut() { setProfileOpen(false); setOpen(false); await logout(); }
  const sidebarWidth = collapsed ? 'lg:pl-[80px]' : 'lg:pl-[280px]'; const sidebarSize = collapsed ? 'lg:w-[80px]' : 'lg:w-[280px]';

  return <div className="min-h-[100dvh] min-w-0 overflow-x-hidden bg-[var(--site-bg)] font-sans text-[var(--site-text)]">
    <button className={`fixed inset-0 z-30 bg-slate-950/60 lg:hidden ${open ? 'block' : 'hidden'}`} aria-label="Close navigation" onClick={close} />
    <aside className={`fixed inset-y-0 left-0 z-40 flex w-[280px] max-w-[88vw] flex-col border-r border-[#263449] bg-[#101827] text-[#E2E8F0] shadow-[10px_0_30px_rgba(15,23,42,.18)] transition-[width,transform] duration-200 ${sidebarSize} ${open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}`}>
      <div className={`flex min-h-[104px] items-center border-b border-[#263449] px-4 ${collapsed ? 'justify-center' : 'justify-between'}`}>
        <Link href="/member/dashboard" onClick={close} className={`flex min-w-0 items-center rounded-xl py-2 transition hover:bg-white/5 ${collapsed ? 'justify-center px-1' : 'gap-3 px-2'}`} title={collapsed ? 'YBC Member Portal' : undefined}><BrandMark variant="compact" size="member" />{!collapsed && <span className="min-w-0"><span className="block whitespace-normal text-[16px] font-bold leading-5 text-white">Yangon Baptist Church</span><span className="mt-1 block text-[10px] font-bold uppercase tracking-[.15em] text-[#F4C430]">YBC Member Portal</span></span>}</Link>
        <button ref={closeButtonRef} onClick={close} aria-label="Close navigation" className="rounded-lg p-2 text-slate-300 hover:bg-white/10 lg:hidden"><X className="h-5 w-5" /></button>
      </div>
      <nav aria-label="Member navigation" className="member-scrollbar min-h-0 flex-1 overflow-y-auto px-3 py-5">
        {groups.map((group) => <section key={group.label} className="mb-5 last:mb-0">
          {!collapsed ? <button onClick={() => setExpanded((value) => ({ ...value, [group.label]: !value[group.label] }))} className="mb-2 flex w-full items-center justify-between px-3 text-left text-[11px] font-bold uppercase tracking-[.14em] text-[#94A3B8] hover:text-white"><span>{group.label}</span><ChevronDown className={`h-3.5 w-3.5 transition-transform ${expanded[group.label] ? '' : '-rotate-90'}`} /></button> : <span className="sr-only">{group.label}</span>}
          <div className={`space-y-1 ${!collapsed && !expanded[group.label] ? 'hidden' : ''}`}>{group.items.map((item) => { const active = isActive(pathname, item.href); const Icon = item.icon; return <Link key={`${item.label}-${item.href}`} href={item.href} onClick={close} aria-current={active ? 'page' : undefined} title={collapsed ? item.label : undefined} className={`group flex min-h-[46px] items-center rounded-[10px] px-3 text-[13px] font-medium transition-colors duration-150 ${collapsed ? 'justify-center' : 'gap-3'} ${active ? 'bg-[#C8102E] text-white shadow-[inset_4px_0_0_#F4C430]' : 'text-[#E2E8F0] hover:bg-[#243247] hover:text-white'}`}><Icon className="h-5 w-5 shrink-0" strokeWidth={active ? 2.25 : 1.9} />{!collapsed && <span className="truncate">{item.label}</span>}</Link>; })}</div>
        </section>)}
      </nav>
      <div className="border-t border-[#263449] p-3"><div className={`flex items-center rounded-xl bg-[#17243A] p-3 ${collapsed ? 'justify-center' : 'gap-3'}`} title={collapsed ? user?.name ?? 'Member' : undefined}><span className="grid h-10 w-10 shrink-0 place-items-center rounded-full border-2 border-[#F4C430] bg-[#C8102E] text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'M'}</span>{!collapsed && <div className="min-w-0"><p className="truncate text-sm font-bold text-white">{user?.name ?? 'Member'}</p><p className="truncate text-xs capitalize text-[#94A3B8]">{user?.auth_role?.replaceAll('_', ' ') ?? 'Church member'}</p></div>}</div><button onClick={() => void signOut()} title={collapsed ? 'Sign out' : undefined} className={`mt-2 flex min-h-[42px] w-full items-center rounded-[10px] px-3 text-sm font-semibold text-[#CBD5E1] transition hover:bg-[#243247] hover:text-white ${collapsed ? 'justify-center' : 'gap-3'}`}><LogOut className="h-5 w-5" />{!collapsed && 'Sign out'}</button></div>
    </aside>
    <div className={`min-w-0 transition-[padding] duration-200 ${sidebarWidth}`}>
      <header className="sticky top-0 z-20 flex min-h-[76px] min-w-0 items-center gap-3 border-b border-[#E2E8F0] bg-white/95 px-4 backdrop-blur dark:border-[#263449] dark:bg-[#141F30]/95 sm:px-6 lg:px-8">
        <button aria-label="Open navigation" className="shrink-0 rounded-xl p-2 text-[#101827] hover:bg-slate-100 dark:text-white dark:hover:bg-white/10 lg:hidden" onClick={() => setOpen(true)}><Menu className="h-5 w-5" /></button><button aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'} className="hidden shrink-0 rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-[#C8102E] dark:text-slate-300 dark:hover:bg-white/10 lg:block" onClick={() => setCollapsed((value) => !value)}>{collapsed ? <PanelLeftOpen className="h-5 w-5" /> : <PanelLeftClose className="h-5 w-5" />}</button>
        <div className="hidden min-w-[168px] lg:block"><p className="text-[10px] font-bold uppercase tracking-[.14em] text-slate-500 dark:text-[#94A3B8]">YBC Member Portal</p><p className="mt-1 truncate text-base font-bold text-[#101827] dark:text-white">{currentTitle}</p></div>
        <form onSubmit={submitSearch} className="mx-auto hidden min-w-0 w-full max-w-[620px] sm:block"><label className="relative block"><span className="sr-only">Search authorized member content</span><Search className="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400" /><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search events, announcements, sermons..." className="h-[42px] w-full rounded-xl border border-[#E2E8F0] bg-[#F5F7FB] pl-11 pr-4 text-sm text-[#101827] outline-none transition focus:border-[#C8102E] focus:ring-4 focus:ring-[#C8102E]/10 dark:border-[#263449] dark:bg-[#1E293B] dark:text-white dark:placeholder:text-[#94A3B8]" /></label></form>
        <div className="ml-auto flex shrink-0 items-center gap-1 sm:gap-2"><label className="sr-only" htmlFor="member-language">Language</label><select id="member-language" value={language} onChange={(event) => void changeLanguage(event.target.value as 'en' | 'my')} className="hidden h-9 rounded-lg border-0 bg-transparent px-1 text-xs font-bold text-slate-600 outline-none hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10 sm:block"><option value="en">English</option><option value="my">မြန်မာ</option></select><Link href="/member/notifications" aria-label={`${unread} unread notifications`} className="relative rounded-xl p-2 text-[#101827] hover:bg-slate-100 dark:text-white dark:hover:bg-white/10"><Bell className="h-5 w-5" />{unread > 0 && <span className="absolute right-0 top-0 grid min-h-4 min-w-4 place-items-center rounded-full bg-[#C8102E] px-1 text-[9px] font-bold text-white">{unread > 9 ? '9+' : unread}</span>}</Link><div ref={profileRef} className="relative"><button onClick={() => setProfileOpen((value) => !value)} aria-expanded={profileOpen} className="flex items-center gap-2 rounded-xl p-1.5 hover:bg-slate-100 dark:hover:bg-white/10"><span className="grid h-9 w-9 place-items-center rounded-full border-2 border-[#F4C430] bg-[#C8102E] text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'M'}</span><span className="hidden max-w-36 text-left sm:block"><span className="block truncate text-sm font-bold text-[#101827] dark:text-white">{user?.name ?? 'Member'}</span><span className="block truncate text-[11px] capitalize text-slate-500 dark:text-[#94A3B8]">{user?.auth_role?.replaceAll('_', ' ') ?? 'Church member'}</span></span><ChevronDown className="hidden h-4 w-4 text-slate-500 sm:block" /></button>{profileOpen && <div className="absolute right-0 top-[52px] z-50 w-60 rounded-2xl border border-[#E2E8F0] bg-white p-2 shadow-2xl dark:border-[#263449] dark:bg-[#141F30]"><Link href="/member/profile" onClick={() => setProfileOpen(false)} className="block rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-white/10">My Profile</Link><Link href="/member/settings" onClick={() => setProfileOpen(false)} className="block rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-white/10">Account Settings</Link><div className="my-2 border-t border-[#E2E8F0] dark:border-[#263449]" /><p className="px-3 py-1 text-[10px] font-bold uppercase tracking-[.14em] text-slate-500 dark:text-[#94A3B8]">Theme preference</p><div className="grid grid-cols-3 gap-1 p-1">{(['light', 'dark', 'system'] as const).map((option) => <button key={option} onClick={() => { setTheme(option); setProfileOpen(false); }} className={`rounded-lg px-2 py-2 text-xs capitalize ${theme === option ? 'bg-[#C8102E] font-bold text-white' : 'hover:bg-slate-100 dark:hover:bg-white/10'}`}>{option}</button>)}</div><button onClick={() => void signOut()} className="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-[#C8102E] hover:bg-red-50 dark:hover:bg-red-950/30"><LogOut className="h-4 w-4" />Sign out</button></div>}</div></div>
      </header>
      <main className="min-w-0 box-border pb-24 lg:pb-0"><div className="mx-auto min-w-0 w-full max-w-[1480px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">{children}</div></main>
      <footer className="px-5 py-8 text-center text-xs text-slate-500 dark:text-[#94A3B8]">Yangon Baptist Church · YBC Member Portal</footer>
    </div>
    <nav aria-label="Mobile navigation" className="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-[#E2E8F0] bg-white/95 px-2 py-2 shadow-2xl backdrop-blur dark:border-[#263449] dark:bg-[#141F30]/95 lg:hidden">{mobileLinks.map((item) => { const active = isActive(pathname, item.href); const Icon = item.icon; return <Link key={item.label} href={item.href} className={`flex flex-col items-center gap-1 rounded-xl py-1.5 text-[10px] font-bold ${active ? 'text-[#C8102E]' : 'text-slate-500 dark:text-[#94A3B8]'}`}><Icon className="h-5 w-5" />{item.label}</Link>; })}</nav>
  </div>;
}
