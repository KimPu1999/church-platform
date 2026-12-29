'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useState } from 'react';
import { BarChart3, Bell, BookOpen, CalendarDays, Church, DollarSign, FileText, Globe2, HeartHandshake, Image, Inbox, LayoutDashboard, LogOut, Menu, Settings, ShieldCheck, Users, Workflow, X } from 'lucide-react';
import { AuthGuard, useAuth } from '@/components/auth';

type NavItem = { label: string; href: string; icon: typeof LayoutDashboard };
const navItems: NavItem[] = [
  { label: 'Dashboard', href: '/admin/dashboard', icon: LayoutDashboard },
  { label: 'Website Management', href: '/admin/website', icon: Globe2 },
  { label: 'Publishing Center', href: '/admin/publishing', icon: Workflow }, { label: 'Contact Inbox', href: '/admin/inbox', icon: Inbox },
  { label: 'Visit Requests', href: '/admin/visits', icon: HeartHandshake }, { label: 'Service Schedule', href: '/admin/services', icon: CalendarDays },
  { label: 'Members', href: '/admin/members', icon: Users }, { label: 'Families', href: '/admin/families', icon: HeartHandshake },
  { label: 'Fellowships', href: '/admin/fellowships', icon: Church }, { label: 'Attendance', href: '/admin/attendance', icon: CalendarDays },
  { label: 'Announcements', href: '/admin/announcements', icon: Bell }, { label: 'Photo Gallery', href: '/admin/gallery', icon: Image },
  { label: 'Events & Worship', href: '/admin/events', icon: CalendarDays }, { label: 'Sermons & Teaching', href: '/admin/sermons', icon: BookOpen },
  { label: 'Prayer Ministry', href: '/admin/prayer', icon: HeartHandshake }, { label: 'Finance', href: '/admin/finance', icon: DollarSign },
  { label: 'Reports & Analytics', href: '/admin/reports', icon: BarChart3 }, { label: 'Users', href: '/admin/users', icon: Users },
  { label: 'Audit Logs', href: '/admin/audit-logs', icon: FileText }, { label: 'Settings', href: '/admin/settings', icon: Settings },
];

export default function AdminLayout({ children }: { children: React.ReactNode }) {
  return <AuthGuard roles={['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer']}><AdminShell>{children}</AdminShell></AuthGuard>;
}

function AdminShell({ children }: { children: React.ReactNode }) {
  const [open, setOpen] = useState(false); const { user, logout } = useAuth(); const pathname = usePathname(); const router = useRouter();
  async function signOut() { await logout(); router.replace('/login'); }
  return <div className="min-h-screen bg-[#f5f6f8] dark:bg-slate-950">
    {open && <button aria-label="Close navigation" className="fixed inset-0 z-30 bg-slate-950/40 md:hidden" onClick={() => setOpen(false)} />}
    <aside className={`fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform dark:border-slate-800 dark:bg-slate-900 ${open ? 'translate-x-0' : '-translate-x-full md:translate-x-0'}`}>
      <div className="flex h-20 items-center justify-between border-b border-slate-100 px-5 dark:border-slate-800"><Link href="/admin/dashboard" className="flex items-center gap-3" onClick={() => setOpen(false)}><span className="grid h-10 w-10 place-items-center rounded-xl bg-gold text-lg text-white">✦</span><span><span className="block font-serif font-bold text-navy dark:text-white">Grace Community</span><span className="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Church Admin</span></span></Link><button aria-label="Close navigation" className="rounded-lg p-2 text-slate-500 md:hidden" onClick={() => setOpen(false)}><X className="h-5 w-5" /></button></div>
      <nav className="flex-1 overflow-y-auto px-3 py-4"><div className="space-y-1">{navItems.map(({ label, href, icon: Icon }) => { const active = pathname === href || (href !== '/admin/dashboard' && pathname.startsWith(`${href}/`)); return <Link key={href} href={href} onClick={() => setOpen(false)} className={`flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition ${active ? 'bg-navy text-white shadow-md shadow-navy/10' : 'text-slate-600 hover:bg-slate-100 hover:text-navy dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white'}`}><Icon className={`h-4 w-4 shrink-0 ${active ? 'text-gold' : 'text-slate-400'}`} />{label}</Link>; })}</div></nav>
      <div className="border-t border-slate-100 p-4 dark:border-slate-800"><div className="mb-3 flex items-center gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800"><span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-navy text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span><div className="min-w-0"><p className="truncate text-sm font-bold text-navy dark:text-white">{user?.name ?? 'Administrator'}</p><p className="truncate text-xs capitalize text-slate-500">{user?.auth_role?.replaceAll('_', ' ') ?? 'Admin'}</p></div></div><button onClick={() => void signOut()} className="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-red-50 hover:text-red-700 dark:text-slate-300 dark:hover:bg-red-950/30 dark:hover:text-red-300"><LogOut className="h-4 w-4" />Sign out</button></div>
    </aside>
    <div className="md:pl-72"><header className="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-5 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90 md:px-8"><button aria-label="Open navigation" className="rounded-lg p-2 text-navy hover:bg-slate-100 dark:text-white dark:hover:bg-slate-800 md:hidden" onClick={() => setOpen(true)}><Menu className="h-5 w-5" /></button><div className="hidden items-center gap-2 text-sm font-semibold text-slate-500 md:flex"><ShieldCheck className="h-4 w-4 text-gold" />Protected church administration</div><div className="ml-auto flex items-center gap-3 text-sm"><span className="hidden text-slate-500 sm:block">{user?.email}</span><span className="grid h-9 w-9 place-items-center rounded-full bg-gold text-sm font-bold text-white">{user?.name?.[0]?.toUpperCase() ?? 'A'}</span></div></header>{children}</div>
  </div>;
}
