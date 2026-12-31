'use client';

import Link from 'next/link';
import {
  AlertTriangle, ArrowRight, BellRing, Building2, CalendarDays, CheckCircle2,
  ClipboardList, Megaphone, Package, RefreshCw, Send, ShieldAlert, Users,
  Wrench,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type CommunicationDashboard = {
  total_announcements: number;
  published_announcements: number;
  draft_campaigns: number;
  scheduled_campaigns: number;
  awaiting_approval: number;
  successful_deliveries: number;
  failed_deliveries: number;
  newsletters_published: number;
  bulletins_published: number;
  provider_health: Record<string, string | { status?: string }>;
  upcoming: { id: number; reference: string; name: string; channel: string; status: string; scheduled_at: string }[];
  kpis?: { draft_campaigns: number; awaiting_approval: number; scheduled_campaigns: number; queued_deliveries: number; delivered: number; failed: number; suppressed: number };
};

type Campaign = { id: number; reference: string; name: string; channel: string; status: string; scheduled_at?: string | null; created_at: string };
type FacilityDashboard = { total_buildings: number; active_rooms: number; today_bookings: number; pending_bookings: number; equipment_available: number; equipment_checked_out: number; overdue_equipment: number; open_maintenance: number; pending_cleaning: number; today: { id: number; facility_name?: string; booking_start_at: string; booking_end_at: string; status: string }[] };
type AssetOverview = { total_assets: number; active_assets: number; assigned_assets: number; borrowed_assets: number; maintenance_assets: number; open_repairs: number; overdue_loans: number; warranties_expiring: number; acquisition_cost: number | string };

const shell = 'min-h-screen bg-[#F5F7FB] px-5 py-8 dark:bg-slate-950';
const title = 'font-serif text-3xl font-bold text-ybc-burgundy dark:text-white';
const button = 'rounded-xl bg-ybc-red px-4 py-3 text-sm font-bold text-white hover:bg-ybc-red-dark';

export function CommunicationsDashboardPage() {
  const [data, setData] = useState<CommunicationDashboard | null>(null);
  const [campaigns, setCampaigns] = useState<Campaign[]>([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  async function load() {
    setLoading(true); setError('');
    try {
      const [dashboard, campaignRows] = await Promise.all([
        apiFetch<{ data: CommunicationDashboard }>('/v1/admin/communications/dashboard'),
        apiFetch<{ data: { data: Campaign[] } }>('/v1/admin/communications/campaigns?per_page=8'),
      ]);
      const payload = dashboard.data;
      setData({ ...payload, ...(payload.kpis ?? {}), successful_deliveries: payload.kpis?.delivered ?? payload.successful_deliveries, failed_deliveries: payload.kpis?.failed ?? payload.failed_deliveries }); setCampaigns(campaignRows.data?.data ?? []);
    } catch (e) { setError(e instanceof Error ? e.message : 'Communication data is unavailable.'); }
    finally { setLoading(false); }
  }

  useEffect(() => { void load(); }, []);
  const cards: [string, keyof CommunicationDashboard, typeof Megaphone][] = [
    ['Total announcements', 'total_announcements', Megaphone],
    ['Published announcements', 'published_announcements', CheckCircle2],
    ['Draft campaigns', 'draft_campaigns', ClipboardList],
    ['Awaiting approval', 'awaiting_approval', ShieldAlert],
    ['Scheduled campaigns', 'scheduled_campaigns', CalendarDays],
    ['Successful deliveries', 'successful_deliveries', Send],
    ['Failed deliveries', 'failed_deliveries', AlertTriangle],
    ['Published newsletters', 'newsletters_published', BellRing],
  ];
  return <main className={shell}><div className="mx-auto max-w-7xl">
    <header className="flex flex-col justify-between gap-4 md:flex-row md:items-end"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church communications</p><h1 className={`mt-2 ${title}`}>Communications center</h1><p className="mt-2 text-sm text-slate-500">Announcements, campaigns, newsletters and delivery readiness from PostgreSQL.</p></div><button onClick={() => void load()} className={button}><RefreshCw className={`mr-2 inline h-4 w-4 ${loading ? 'animate-spin' : ''}`} />Refresh</button></header>
    {error && <Card className="mt-6 border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/30"><ShieldAlert className="mr-2 inline h-5 w-5" />{error}</Card>}
    <div className="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{cards.map(([label, key, Icon]) => <Card key={key}><Icon className="h-5 w-5 text-ybc-gold" /><p className="mt-4 text-sm text-slate-500">{label}</p><p className="mt-1 text-3xl font-bold text-ybc-burgundy dark:text-white">{loading ? '…' : Number(data?.[key] ?? 0).toLocaleString()}</p></Card>)}</div>
    <div className="mt-6 grid gap-6 lg:grid-cols-[1.25fr_.75fr]">
      <Card className="overflow-hidden p-0"><div className="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800"><div><h2 className="font-bold text-ybc-burgundy dark:text-white">Recent campaigns</h2><p className="mt-1 text-xs text-slate-500">Permission-scoped communication records</p></div><Link href="/admin/communications/campaigns" className="text-sm font-bold text-ybc-red">View all <ArrowRight className="inline h-4 w-4" /></Link></div><div className="overflow-x-auto"><table className="w-full min-w-[620px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-900"><tr><th className="px-5 py-3">Campaign</th><th className="px-5 py-3">Channel</th><th className="px-5 py-3">Status</th><th className="px-5 py-3">Scheduled</th></tr></thead><tbody>{campaigns.map((row) => <tr key={row.id} className="border-t border-slate-100 dark:border-slate-800"><td className="px-5 py-4"><p className="font-semibold text-ybc-burgundy dark:text-white">{row.name}</p><p className="mt-1 font-mono text-[11px] text-slate-400">{row.reference}</p></td><td className="px-5 py-4 uppercase text-xs text-slate-500">{row.channel}</td><td className="px-5 py-4"><span className="rounded-full bg-ybc-yellow/30 px-2.5 py-1 text-xs font-bold text-black">{row.status}</span></td><td className="px-5 py-4 text-xs text-slate-500">{row.scheduled_at ? new Date(row.scheduled_at).toLocaleString() : '—'}</td></tr>)}{!campaigns.length && <tr><td colSpan={4} className="px-5 py-12 text-center text-sm text-slate-400">No communication campaigns found.</td></tr>}</tbody></table></div></Card>
      <Card><h2 className="font-bold text-ybc-burgundy dark:text-white">Communication tools</h2><div className="mt-4 grid gap-3">{[['Create campaign', '/admin/communications/campaigns', Send], ['Approvals', '/admin/communications/approvals', ShieldAlert], ['Delivery queue', '/admin/communications/deliveries', ClipboardList], ['Templates', '/admin/communications/templates', BellRing], ['Audiences', '/admin/communications/audiences', Users], ['Reports', '/admin/communications/reports', CheckCircle2], ['Provider settings', '/admin/communications/providers', Wrench], ['Emergency notices', '/admin/communications/emergency', AlertTriangle], ['Newsletters', '/admin/communications/newsletters', BellRing], ['Bulletins', '/admin/communications/bulletins', Megaphone], ['Announcements', '/admin/announcements', ClipboardList]].map(([label, href, Icon]) => <Link key={href as string} href={href as string} className="flex items-center gap-3 rounded-xl border border-slate-200 p-4 text-sm font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:text-white"><Icon className="h-5 w-5 text-ybc-gold" />{label as string}<ArrowRight className="ml-auto h-4 w-4 text-ybc-gold" /></Link>)}</div><div className="mt-5 rounded-xl bg-slate-50 p-4 dark:bg-slate-900"><p className="text-xs font-bold uppercase tracking-wider text-slate-500">Provider readiness</p>{Object.entries(data?.provider_health ?? {}).map(([provider, value]) => { const status = typeof value === 'string' ? value : value.status ?? 'not_configured'; return <div key={provider} className="mt-3 flex justify-between text-sm"><span className="capitalize">{provider}</span><span className={status === 'configured' ? 'font-bold text-green-600' : 'text-slate-500'}>{status.replaceAll('_', ' ')}</span></div>})}</div></Card>
    </div>
  </div></main>;
}

export function FacilitiesAssetsDashboardPage() {
  const [facility, setFacility] = useState<FacilityDashboard | null>(null);
  const [assets, setAssets] = useState<AssetOverview | null>(null);
  const [error, setError] = useState(''); const [loading, setLoading] = useState(true);
  async function load() { setLoading(true); setError(''); try { const [f, a] = await Promise.all([apiFetch<{ data: FacilityDashboard }>('/v1/admin/facility-operations/dashboard'), apiFetch<{ data: AssetOverview }>('/v1/admin/assets/overview')]); setFacility(f.data); setAssets(a.data); } catch (e) { setError(e instanceof Error ? e.message : 'Facilities and asset data is unavailable.'); } finally { setLoading(false); } }
  useEffect(() => { void load(); }, []);
  const cards: [string, number | string | undefined, typeof Building2][] = [['Buildings', facility?.total_buildings, Building2], ['Active rooms', facility?.active_rooms, Building2], ["Today's bookings", facility?.today_bookings, CalendarDays], ['Pending bookings', facility?.pending_bookings, ClipboardList], ['Registered assets', assets?.total_assets, Package], ['Active assets', assets?.active_assets, CheckCircle2], ['Open repairs', assets?.open_repairs, Wrench], ['Overdue loans', assets?.overdue_loans, AlertTriangle]];
  const links = [['Buildings', '/admin/facilities/buildings'], ['Rooms', '/admin/facilities/rooms'], ['Reservations', '/admin/facilities/reservations'], ['Maintenance', '/admin/facilities/maintenance'], ['Asset register', '/admin/assets'], ['Inventory', '/admin/inventory'], ['Asset audits', '/admin/assets/audits'], ['Reports', '/admin/facilities/reports']];
  return <main className={shell}><div className="mx-auto max-w-7xl"><header className="flex flex-col justify-between gap-4 md:flex-row md:items-end"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church office operations</p><h1 className={`mt-2 ${title}`}>Facilities & assets</h1><p className="mt-2 text-sm text-slate-500">Rooms, bookings, equipment, church property and maintenance in one permission-scoped workspace.</p></div><button onClick={() => void load()} className={button}><RefreshCw className={`mr-2 inline h-4 w-4 ${loading ? 'animate-spin' : ''}`} />Refresh</button></header>{error && <Card className="mt-6 border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/30"><ShieldAlert className="mr-2 inline h-5 w-5" />{error}</Card>}<div className="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">{cards.map(([label, value, Icon]) => <Card key={label}><Icon className="h-5 w-5 text-ybc-gold" /><p className="mt-4 text-sm text-slate-500">{label}</p><p className="mt-1 text-3xl font-bold text-ybc-burgundy dark:text-white">{loading ? '…' : Number(value ?? 0).toLocaleString()}</p></Card>)}</div><div className="mt-6 grid gap-6 lg:grid-cols-[1.1fr_.9fr]"><Card><div className="flex items-center gap-3"><CalendarDays className="h-5 w-5 text-ybc-gold" /><h2 className="font-bold text-ybc-burgundy dark:text-white">Today’s bookings</h2></div><div className="mt-5 space-y-3">{facility?.today?.length ? facility.today.map((item) => <div key={item.id} className="rounded-xl border border-slate-100 p-4 dark:border-slate-800"><p className="font-semibold text-ybc-burgundy dark:text-white">{item.facility_name ?? 'Facility reservation'}</p><p className="mt-1 text-xs text-slate-500">{item.booking_start_at} – {item.booking_end_at} · {item.status}</p></div>) : <p className="py-8 text-center text-sm text-slate-400">No bookings today.</p>}</div></Card><Card><div className="flex items-center gap-3"><Wrench className="h-5 w-5 text-ybc-gold" /><h2 className="font-bold text-ybc-burgundy dark:text-white">Maintenance overview</h2></div><div className="mt-5 space-y-3 text-sm"><div className="flex justify-between"><span>Facility open maintenance</span><b>{facility?.open_maintenance ?? 0}</b></div><div className="flex justify-between"><span>Asset maintenance</span><b>{assets?.maintenance_assets ?? 0}</b></div><div className="flex justify-between"><span>Cleaning tasks</span><b>{facility?.pending_cleaning ?? 0}</b></div><div className="flex justify-between"><span>Overdue equipment</span><b>{facility?.overdue_equipment ?? 0}</b></div></div><Link href="/admin/facilities/maintenance" className="mt-6 inline-block text-sm font-bold text-ybc-red">Open maintenance queue <ArrowRight className="inline h-4 w-4" /></Link></Card></div><Card className="mt-6"><div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{links.map(([label, href]) => <Link key={href} href={href} className="rounded-xl border border-slate-200 bg-white p-4 text-sm font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><ClipboardList className="mb-3 h-5 w-5 text-ybc-gold" />{label}<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /></Link>)}</div></Card></div></main>;
}

export function VolunteerDashboardPage() {
  return <main className={shell}><div className="mx-auto max-w-5xl"><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church workforce</p><h1 className={`mt-2 ${title}`}>Volunteer & staffing</h1><p className="mt-2 text-sm text-slate-500">A single place for service opportunities, ministry participation and event assignments.</p><Card className="mt-7 border-amber-200 bg-amber-50 dark:border-amber-900/50 dark:bg-amber-950/20"><div className="flex gap-3"><AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" /><div><h2 className="font-bold text-amber-900 dark:text-amber-200">Volunteer registry API is not enabled yet</h2><p className="mt-2 text-sm leading-6 text-amber-800 dark:text-amber-300">The current backend has ministry membership and event volunteer workflows, but no central volunteer profile, application or shift registry. This page therefore shows no invented counts or assignments.</p></div></div></Card><div className="mt-6 grid gap-4 sm:grid-cols-2"><Link href="/admin/ministries/dashboard" className="rounded-2xl border border-slate-200 bg-white p-5 font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><Users className="mb-4 h-6 w-6 text-ybc-gold" />Ministry participation<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /><p className="mt-2 text-sm font-normal text-slate-500">Review ministry members, leaders and service records already stored in PostgreSQL.</p></Link><Link href="/admin/hr" className="rounded-2xl border border-slate-200 bg-white p-5 font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><Users className="mb-4 h-6 w-6 text-ybc-gold" />HR & workforce<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /><p className="mt-2 text-sm font-normal text-slate-500">Open staff and workforce administration without mixing it with member volunteer records.</p></Link><Link href="/admin/events/operations" className="rounded-2xl border border-slate-200 bg-white p-5 font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><CalendarDays className="mb-4 h-6 w-6 text-ybc-gold" />Event operations<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /><p className="mt-2 text-sm font-normal text-slate-500">Manage event-specific volunteer roles, shifts and assignments where supported.</p></Link><Link href="/admin/settings" className="rounded-2xl border border-slate-200 bg-white p-5 font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><ShieldAlert className="mb-4 h-6 w-6 text-ybc-gold" />Implementation note<ArrowRight className="float-right h-4 w-4 text-ybc-gold" /><p className="mt-2 text-sm font-normal text-slate-500">Add the volunteer registry schema and permission set before accepting volunteer applications.</p></Link></div></div></main>;
}
