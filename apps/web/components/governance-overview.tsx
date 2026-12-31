'use client';

import Link from 'next/link';
import { AlertTriangle, ArrowRight, CalendarDays, CheckCircle2, ClipboardList, FileText, Gavel, Landmark, RefreshCw, ShieldAlert, Users } from 'lucide-react';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type Dashboard = {
  active_board_members: number;
  active_deacons: number;
  active_committees: number;
  upcoming_meetings: number;
  pending_resolutions: number;
  open_action_items: number;
  policies_due_review: number;
  overdue_action_items: number;
  upcoming_meeting_rows: { id: number; meeting_code: string; title: string; starts_at: string; status: string; body_name?: string }[];
  actions: { id: number; action_code: string; title: string; due_on?: string; status: string }[];
};

const links = [
  ['Committees', '/admin/committees', Landmark], ['Board members', '/admin/governance/members', Users], ['Decision register', '/admin/governance/decisions', Gavel],
  ['Meetings & agendas', '/admin/governance/meetings', CalendarDays], ['Resolutions', '/admin/governance/resolutions', Gavel],
  ['Constitution & policies', '/admin/governance/documents', FileText], ['Action items', '/admin/governance/actions', ClipboardList],
  ['Elections', '/admin/governance/elections', CheckCircle2], ['Reports', '/admin/governance/reports', FileText],
] as const;

export function GovernanceOverview() {
  const [data, setData] = useState<Dashboard | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  async function load() { setLoading(true); setError(''); try { setData((await apiFetch<{ data: Dashboard }>('/v1/admin/governance/dashboard')).data); } catch (e) { setError(e instanceof Error ? e.message : 'Governance data is unavailable.'); } finally { setLoading(false); } }
  useEffect(() => { void load(); }, []);
  const stats: [string, keyof Dashboard, typeof Landmark][] = [
    ['Active committees', 'active_committees', Landmark], ['Board members', 'active_board_members', Users],
    ['Upcoming meetings', 'upcoming_meetings', CalendarDays], ['Pending resolutions', 'pending_resolutions', Gavel],
    ['Open action items', 'open_action_items', ClipboardList], ['Active deacons', 'active_deacons', Users],
    ['Policies due for review', 'policies_due_review', FileText], ['Overdue action items', 'overdue_action_items', AlertTriangle],
  ];
  return <main className="min-h-screen bg-[#F5F7FB] px-5 py-8 dark:bg-[#0B1220]"><div className="mx-auto max-w-7xl">
    <header className="flex flex-col justify-between gap-4 md:flex-row md:items-end"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">YBC Administration</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">Church Governance</h1><p className="mt-2 text-sm text-slate-500">Manage church leadership, committees, meetings, resolutions and governance records.</p></div><div className="flex flex-wrap gap-2"><Link href="/admin/committees/create" className="rounded-xl bg-ybc-red px-4 py-3 text-sm font-bold text-white">Create committee</Link><Link href="/admin/governance/meetings" className="rounded-xl bg-ybc-yellow px-4 py-3 text-sm font-bold text-black">Schedule meeting</Link><Link href="/admin/governance/resolutions" className="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-bold text-ybc-burgundy dark:border-slate-700 dark:bg-[#141F30] dark:text-white">Create resolution</Link><button onClick={() => void load()} className="rounded-xl border border-slate-200 bg-white p-3 text-ybc-burgundy dark:border-slate-700 dark:bg-[#141F30] dark:text-white" aria-label="Refresh governance dashboard"><RefreshCw className={loading ? 'h-5 w-5 animate-spin' : 'h-5 w-5'} /></button></div></header>
    {error && <Card className="mt-6 border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/30"><ShieldAlert className="mr-2 inline h-5 w-5" />{error}</Card>}
    <div className="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{stats.map(([label, key, Icon]) => <Card key={key}><Icon className="h-5 w-5 text-ybc-gold" /><p className="mt-4 text-sm text-slate-500">{label}</p><p className="mt-1 text-3xl font-bold text-ybc-burgundy dark:text-white">{loading ? '…' : Number(data?.[key] ?? 0).toLocaleString()}</p></Card>)}</div>
    <div className="mt-6 grid gap-6 lg:grid-cols-2"><Card><div className="flex items-center justify-between"><div><h2 className="font-bold text-ybc-burgundy dark:text-white">Upcoming meetings</h2><p className="mt-1 text-xs text-slate-500">Scheduled governance meetings visible to your role</p></div><Link href="/admin/governance/meetings" className="text-sm font-bold text-ybc-red">View all <ArrowRight className="inline h-4 w-4" /></Link></div><div className="mt-5 space-y-3">{data?.upcoming_meeting_rows?.length ? data.upcoming_meeting_rows.map((meeting) => <div key={meeting.id} className="rounded-xl border border-slate-100 p-4 dark:border-slate-800"><div className="flex justify-between gap-3"><p className="font-semibold text-ybc-burgundy dark:text-white">{meeting.title}</p><span className="rounded-full bg-ybc-yellow/30 px-2 py-1 text-xs font-bold text-black">{meeting.status}</span></div><p className="mt-1 text-xs text-slate-500">{meeting.meeting_code} · {new Date(meeting.starts_at).toLocaleString()} {meeting.body_name ? `· ${meeting.body_name}` : ''}</p></div>) : <Empty text="No upcoming governance meetings." />}</div></Card><Card><div className="flex items-center justify-between"><div><h2 className="font-bold text-ybc-burgundy dark:text-white">Open action items</h2><p className="mt-1 text-xs text-slate-500">Decision follow-up requiring attention</p></div><Link href="/admin/governance/actions" className="text-sm font-bold text-ybc-red">View all <ArrowRight className="inline h-4 w-4" /></Link></div><div className="mt-5 space-y-3">{data?.actions?.length ? data.actions.map((action) => <div key={action.id} className="rounded-xl border border-slate-100 p-4 dark:border-slate-800"><div className="flex justify-between gap-3"><p className="font-semibold text-ybc-burgundy dark:text-white">{action.title}</p><span className="text-xs font-bold text-ybc-red">{action.status}</span></div><p className="mt-1 text-xs text-slate-500">{action.action_code} · Due {action.due_on ?? 'not set'}</p></div>) : <Empty text="No open action items." />}</div></Card></div>
    <Card className="mt-6"><h2 className="font-bold text-ybc-burgundy dark:text-white">Governance workspace</h2><div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{links.map(([label, href, Icon]) => <Link key={href} href={href} className="rounded-xl border border-slate-200 bg-white p-4 text-sm font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-[#141F30] dark:text-white"><Icon className="mb-3 h-5 w-5 text-ybc-gold" />{label}<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /></Link>)}</div></Card>
  </div></main>;
}

function Empty({ text }: { text: string }) { return <p className="py-8 text-center text-sm text-slate-400">{text}</p>; }
