'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useMemo, useState, type FormEvent, type ReactNode } from 'react';
import {
  Bell,
  BookOpen,
  CalendarDays,
  ChevronDown,
  GraduationCap,
  HandCoins,
  HeartHandshake,
  House,
  IdCard,
  Image,
  Layers3,
  LockKeyhole,
  LogOut,
  Menu,
  MessageSquare,
  Search,
  Settings,
  ShieldCheck,
  UserRound,
  Users,
  X,
} from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { useAuth } from '@/components/auth';
import { BrandMark } from '@/components/branding';
import { useTheme } from 'next-themes';

type NavItem = readonly [string, string, typeof House];
type NavGroup = { label: string; items: NavItem[] };

const groups: NavGroup[] = [
  { label: 'Main', items: [['Dashboard', '/member/dashboard', House], ['My Profile', '/member/profile', UserRound], ['Membership ID', '/member/digital-id', IdCard], ['My Family', '/member/family', Users]] },
  { label: 'Church Life', items: [['My Fellowship', '/member/fellowship', Layers3], ['My Ministries', '/member/ministries', HeartHandshake], ['Church Events', '/member/events', CalendarDays], ['My Calendar', '/member/events', CalendarDays], ['Worship Schedule', '/member/worship', BookOpen], ['Volunteer Schedule', '/member/volunteers', Users]] },
  { label: 'Learning', items: [['Learning Academy', '/member/academy', GraduationCap], ['My Courses', '/member/academy', BookOpen], ['My Certificates', '/member/certificates', IdCard]] },
  { label: 'Giving', items: [['My Giving', '/member/contributions', HandCoins], ['Giving Receipts', '/member/contributions/receipts', IdCard]] },
  { label: 'Care', items: [['Prayer Requests', '/member/prayer-requests', HeartHandshake], ['Pastoral Care', '/member/pastoral-care', HeartHandshake]] },
  { label: 'Account', items: [['Notifications', '/member/notifications', Bell], ['Account Settings', '/member/settings', Settings], ['Privacy Settings', '/member/settings/privacy', LockKeyhole], ['Help Center', '/member/support', MessageSquare]] },
];

const mobileLinks = [
  ['Home', '/member/dashboard', House],
  ['Events', '/member/events', CalendarDays],
  ['Calendar', '/member/events', CalendarDays],
  ['Alerts', '/member/notifications', Bell],
  ['Profile', '/member/profile', UserRound],
] as const;

export function MemberPortalLayout({ children }: { children: ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const { user, logout } = useAuth();
  const { theme, setTheme } = useTheme();
  const [open, setOpen] = useState(false);
  const [profileOpen, setProfileOpen] = useState(false);
  const [search, setSearch] = useState('');
  const [unread, setUnread] = useState(0);
  const [language, setLanguage] = useState<'en' | 'my'>('en');

  useEffect(() => {
    let active = true;
    void apiFetch<{ unread_count?: number; data?: { unread_count?: number } }>('/v1/account/notifications')
      .then((response) => { if (active) setUnread(response.unread_count ?? response.data?.unread_count ?? 0); })
      .catch(() => undefined);
    void apiFetch<{ data?: { language?: 'en' | 'my' } }>('/v1/member/settings')
      .then((response) => { if (active && response.data?.language) setLanguage(response.data.language); })
      .catch(() => undefined);
    return () => { active = false; };
  }, [pathname]);

  const currentTitle = useMemo(() => groups.flatMap((group) => group.items).find(([, href]) => pathname === href || (href !== '/member/dashboard' && pathname.startsWith(`${href}/`)))?.[0] ?? 'Member Portal', [pathname]);
  const close = () => setOpen(false);

  function submitSearch(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const value = search.trim();
    if (value.length >= 2) router.push(`/member/search?q=${encodeURIComponent(value)}`);
  }

  async function changeLanguage(next: 'en' | 'my') {
    setLanguage(next);
    await apiFetch('/v1/member/settings', { method: 'PATCH', body: JSON.stringify({ language: next }) }).catch(() => undefined);
  }

  function changeTheme(next: string) {
    setTheme(next);
    setProfileOpen(false);
  }

  return <div className="min-h-screen overflow-x-hidden bg-[#F4F6F8] font-sans text-ybc-black dark:bg-[#0B1220] dark:text-white">
    <button className={`fixed inset-0 z-30 bg-black/40 lg:hidden ${open ? 'block' : 'hidden'}`} aria-label="Close navigation" onClick={close} />
    <aside className={`fixed inset-y-0 left-0 z-40 flex w-[252px] flex-col bg-[#101827] text-white shadow-[10px_0_30px_rgba(15,23,42,.12)] transition-transform duration-200 ${open ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'}`}>
      <div className="border-b border-white/10 px-4 pb-5 pt-4">
        <div className="flex justify-end lg:hidden"><button onClick={close} aria-label="Close navigation" className="rounded-lg p-2 text-white/70 hover:bg-white/10"><X className="h-5 w-5" /></button></div>
        <Link href="/member/dashboard" onClick={close} className="flex items-center gap-3 rounded-xl px-2 py-1.5 text-left transition hover:bg-white/5">
          <BrandMark variant="compact" size="header" />
          <span className="min-w-0"><span className="block truncate text-[17px] font-bold leading-tight">Yangon Baptist Church</span><span className="mt-1 block text-[9px] font-bold uppercase tracking-[.16em] text-[#FFD000]">YBC Member Portal</span></span>
        </Link>
      </div>
      <nav aria-label="Member navigation" className="flex-1 space-y-4 overflow-y-auto px-3 py-5">
        {groups.map((group) => <section key={group.label}>
          <h2 className="px-3 pb-2 text-[10px] font-bold uppercase tracking-[.2em] text-white/45">{group.label}</h2>
          <div className="space-y-1">{group.items.map(([label, href, Icon]) => {
            const active = pathname === href || (href !== '/member/dashboard' && pathname.startsWith(`${href}/`));
            return <Link key={`${label}-${href}`} href={href} onClick={close} aria-current={active ? 'page' : undefined} className={`flex min-h-[40px] items-center gap-3 rounded-lg px-3 text-[13px] font-semibold transition ${active ? 'bg-ybc-red text-white shadow-[inset_4px_0_0_#FFD000]' : 'text-white/78 hover:bg-white/10 hover:text-white'}`}><Icon className="h-[18px] w-[18px] shrink-0" strokeWidth={1.9} />{label}</Link>;
          })}</div>
        </section>)}
      </nav>
      <div className="border-t border-white/10 p-4">
        <div className="flex items-center gap-3 rounded-xl bg-white/8 p-3">
          <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-ybc-red font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'M'}</span>
          <div className="min-w-0"><p className="truncate text-sm font-bold">{user?.name ?? 'Member'}</p><p className="truncate text-xs text-white/55">Active member</p></div>
        </div>
        <button onClick={() => void logout()} className="mt-2 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold text-white/75 hover:bg-white/10 hover:text-white"><LogOut className="h-4 w-4" />Sign out</button>
      </div>
    </aside>

    <div className="min-w-0 lg:pl-[252px]">
      <header className="sticky top-0 z-20 flex min-h-[72px] items-center gap-3 border-b border-slate-200/90 bg-white/95 px-4 backdrop-blur dark:border-white/10 dark:bg-[#101827]/95 sm:px-6 lg:px-8">
        <button aria-label="Open navigation" className="rounded-lg p-2 text-ybc-black hover:bg-slate-100 dark:text-white dark:hover:bg-white/10 lg:hidden" onClick={() => setOpen(true)}><Menu className="h-5 w-5" /></button>
        <div className="hidden min-w-[150px] lg:block"><p className="text-[11px] font-medium uppercase tracking-[.12em] text-ybc-muted dark:text-slate-400">YBC Member Portal</p><p className="mt-0.5 text-sm font-bold text-ybc-black dark:text-white">{currentTitle}</p></div>
        <form onSubmit={submitSearch} className="mx-auto hidden w-full max-w-[600px] sm:block">
          <label className="relative block"><span className="sr-only">Search member resources</span><Search className="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-ybc-muted" /><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Search announcements, events, sermons..." className="h-11 w-full rounded-xl border border-slate-200 bg-[#F7F8FA] pl-11 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-ybc-red focus:bg-white focus:ring-4 focus:ring-ybc-red/10 dark:border-white/10 dark:bg-[#141F30] dark:text-white dark:focus:bg-[#17243a]" /></label>
        </form>
        <div className="ml-auto flex items-center gap-1 sm:gap-2">
          <button onClick={() => void changeLanguage(language === 'en' ? 'my' : 'en')} className="hidden rounded-lg px-2.5 py-2 text-[11px] font-bold text-ybc-muted hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10 sm:block" aria-label="Change language">{language === 'en' ? 'မြန်မာ' : 'EN'}</button>
          <Link href="/member/notifications" aria-label={`${unread} unread notifications`} className="relative rounded-lg p-2 text-ybc-black hover:bg-slate-100 dark:text-white dark:hover:bg-white/10"><Bell className="h-5 w-5" />{unread > 0 && <span className="absolute right-0 top-0 grid min-h-4 min-w-4 place-items-center rounded-full bg-ybc-red px-1 text-[9px] font-bold text-white">{unread > 9 ? '9+' : unread}</span>}</Link>
          <span className="hidden h-8 border-l border-slate-200 dark:border-white/10 sm:block" />
          <button onClick={() => setProfileOpen((value) => !value)} aria-expanded={profileOpen} className="flex items-center gap-2 rounded-lg p-1.5 hover:bg-slate-100 dark:hover:bg-white/10"><span className="grid h-9 w-9 place-items-center rounded-full bg-ybc-red text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'M'}</span><span className="hidden text-left sm:block"><span className="block max-w-32 truncate text-sm font-bold text-ybc-black dark:text-white">{user?.name ?? 'Member'}</span><span className="block text-[11px] text-ybc-muted">YBC Member</span></span><ChevronDown className="hidden h-4 w-4 text-ybc-muted sm:block" /></button>
          {profileOpen && <div className="absolute right-4 top-[66px] z-50 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-white/10 dark:bg-[#141F30] sm:right-8">
            <Link href="/member/profile" onClick={() => setProfileOpen(false)} className="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-white/10">My Profile</Link>
            <Link href="/member/digital-id" onClick={() => setProfileOpen(false)} className="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-white/10">Membership ID</Link>
            <Link href="/member/settings" onClick={() => setProfileOpen(false)} className="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-white/10">Account Settings</Link>
            <div className="my-1 border-t border-slate-200 dark:border-white/10" />
            <p className="px-3 py-1 text-[10px] font-bold uppercase tracking-[.15em] text-ybc-muted">Appearance</p>
            {(['light', 'dark', 'system'] as const).map((option) => <button key={option} onClick={() => changeTheme(option)} className={`block w-full rounded-lg px-3 py-2 text-left text-sm capitalize hover:bg-slate-100 dark:hover:bg-white/10 ${theme === option ? 'font-bold text-ybc-red' : ''}`}>{option}</button>)}
            <button onClick={() => void logout()} className="mt-1 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-ybc-red hover:bg-red-50 dark:hover:bg-red-950/30"><LogOut className="h-4 w-4" />Sign out</button>
          </div>}
        </div>
      </header>
      <main className="min-w-0 pb-20 lg:pb-0">{children}</main>
      <footer className="px-5 py-8 text-center text-xs text-ybc-muted dark:text-slate-400 sm:px-8">Yangon Baptist Church · YBC Member Portal</footer>
    </div>
    <nav aria-label="Mobile navigation" className="fixed inset-x-0 bottom-0 z-20 grid grid-cols-5 border-t border-slate-200 bg-white/95 px-2 py-2 shadow-2xl backdrop-blur dark:border-white/10 dark:bg-[#101827]/95 lg:hidden">
      {mobileLinks.map(([label, href, Icon]) => { const active = pathname === href || (href !== '/member/dashboard' && pathname.startsWith(`${href}/`)); return <Link key={label} href={href} className={`flex flex-col items-center gap-1 rounded-lg py-1 text-[10px] font-bold ${active ? 'text-ybc-red' : 'text-ybc-muted dark:text-slate-400'}`}><Icon className="h-5 w-5" />{label}</Link>; })}
    </nav>
  </div>;
}
