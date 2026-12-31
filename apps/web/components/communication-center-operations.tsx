'use client';

import Link from 'next/link';
import { AlertTriangle, ArrowLeft, CheckCircle2, RefreshCw, ShieldAlert } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type Section = 'campaigns' | 'templates' | 'audiences' | 'approvals' | 'deliveries' | 'providers' | 'reports' | 'emergency';
type Row = Record<string, unknown>;

const labels: Record<Section, string> = {
  campaigns: 'Campaigns', templates: 'Message templates', audiences: 'Audiences', approvals: 'Approval queue',
  deliveries: 'Delivery queue', providers: 'Provider settings', reports: 'Communication reports', emergency: 'Emergency notices',
};

export function CommunicationCenterOperations({ section }: { section: Section }) {
  const [rows, setRows] = useState<Row[]>([]);
  const [payload, setPayload] = useState<Row | null>(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState('');

  async function load() {
    setLoading(true); setError('');
    try {
      const result = await apiFetch<{ data: { data?: Row[] } | Row }>(`/v1/admin/communications/${section === 'emergency' ? 'emergency-notices' : section}`);
      const data = result.data;
      setPayload(data as Row);
      setRows(Array.isArray((data as { data?: Row[] }).data) ? (data as { data: Row[] }).data : []);
    } catch (e) { setError(e instanceof Error ? e.message : 'Communication data is unavailable.'); }
    finally { setLoading(false); }
  }

  useEffect(() => { void load(); }, [section]);

  async function retry(id: unknown) {
    try { await apiFetch(`/v1/admin/communications/deliveries/${id}/retry`, { method: 'POST', body: JSON.stringify({}) }); setMessage('Delivery re-queued with bounded backoff.'); await load(); }
    catch (e) { setError(e instanceof Error ? e.message : 'Unable to retry delivery.'); }
  }

  return <main className="min-h-screen bg-[#F5F7FB] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-7xl">
    <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end"><div><Link href="/admin/communications" className="text-sm font-bold text-ybc-red"><ArrowLeft className="mr-1 inline h-4 w-4" />Communications center</Link><p className="mt-5 text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church communications</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{labels[section]}</h1><p className="mt-2 text-sm text-slate-500">Permission-scoped records. Recipient contact details and provider secrets are never displayed here.</p></div><button onClick={() => void load()} className="rounded-xl bg-ybc-red px-4 py-3 text-sm font-bold text-white"><RefreshCw className={`mr-2 inline h-4 w-4 ${loading ? 'animate-spin' : ''}`} />Refresh</button></div>
    {error && <Card className="mt-6 border-red-200 bg-red-50 text-red-700"><ShieldAlert className="mr-2 inline h-5 w-5" />{error}</Card>}
    {message && <Card className="mt-6 border-green-200 bg-green-50 text-green-700"><CheckCircle2 className="mr-2 inline h-5 w-5" />{message}</Card>}
    {section === 'campaigns' && <CampaignForm onSaved={load} onError={setError} />}
    {section === 'providers' && <ProviderPanel data={payload} onSaved={load} onError={setError} />}
    {section === 'reports' && <ReportSummary data={payload} />}
    <Card className="mt-6 overflow-x-auto p-0"><table className="w-full min-w-[720px] text-left text-sm"><thead className="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-900"><tr><th className="px-5 py-3">Reference</th><th className="px-5 py-3">Name / status</th><th className="px-5 py-3">Channel</th><th className="px-5 py-3">Updated</th><th className="px-5 py-3" /></tr></thead><tbody>{rows.map((row, index) => <tr key={String(row.id ?? row.reference ?? index)} className="border-t border-slate-100 dark:border-slate-800"><td className="px-5 py-4 font-mono text-xs text-slate-500">{String(row.reference ?? row.id ?? '—')}</td><td className="px-5 py-4"><p className="font-semibold text-ybc-burgundy dark:text-white">{String(row.name ?? row.title ?? row.status ?? 'Record')}</p><p className="mt-1 text-xs text-slate-500">{String(row.status ?? row.severity ?? '—')}</p></td><td className="px-5 py-4 text-xs uppercase text-slate-500">{String(row.channel ?? row.provider_type ?? '—')}</td><td className="px-5 py-4 text-xs text-slate-500">{String(row.updated_at ?? row.created_at ?? row.run_at ?? '—')}</td><td className="px-5 py-4">{section === 'deliveries' && row.status === 'failed' && <button onClick={() => void retry(row.id)} className="rounded-lg border border-ybc-red px-3 py-2 text-xs font-bold text-ybc-red">Retry</button>}</td></tr>)}{!rows.length && <tr><td colSpan={5} className="px-5 py-14 text-center text-sm text-slate-400">{loading ? 'Loading…' : 'No records found.'}</td></tr>}</tbody></table></Card>
  </div></main>;
}

function CampaignForm({ onSaved, onError }: { onSaved: () => Promise<void>; onError: (value: string) => void }) {
  const [form, setForm] = useState({ name: '', campaign_type: 'church_notice', channel: 'in_app', subject: '', body: '', audience_type: 'church_members' });
  const [busy, setBusy] = useState(false);
  async function submit(event: FormEvent) { event.preventDefault(); setBusy(true); onError(''); try { await apiFetch('/v1/admin/communications/campaigns', { method: 'POST', body: JSON.stringify(form) }); setForm({ name: '', campaign_type: 'church_notice', channel: 'in_app', subject: '', body: '', audience_type: 'church_members' }); await onSaved(); } catch (e) { onError(e instanceof Error ? e.message : 'Unable to create campaign.'); } finally { setBusy(false); } }
  return <Card className="mt-6"><h2 className="font-bold text-ybc-burgundy dark:text-white">Create a draft campaign</h2><p className="mt-1 text-xs text-slate-500">Submission and approval are separate actions. Dispatch only creates local queue records.</p><form onSubmit={submit} className="mt-4 grid gap-3 md:grid-cols-2"><input required value={form.name} onChange={e => setForm({ ...form, name: e.target.value })} placeholder="Campaign name" className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" /><select value={form.channel} onChange={e => setForm({ ...form, channel: e.target.value })} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><option value="in_app">In-app</option><option value="email">Email</option><option value="sms">SMS</option><option value="push">Push</option></select><input value={form.subject} onChange={e => setForm({ ...form, subject: e.target.value })} placeholder="Subject (optional)" className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" /><select value={form.audience_type} onChange={e => setForm({ ...form, audience_type: e.target.value })} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><option value="church_members">Church members</option><option value="all_active">All active accounts</option></select><textarea required value={form.body} onChange={e => setForm({ ...form, body: e.target.value })} placeholder="Message body" rows={4} className="rounded-lg border px-3 py-2 text-sm md:col-span-2 dark:border-slate-700 dark:bg-slate-900" /><button disabled={busy} className="rounded-lg bg-ybc-red px-4 py-2 text-sm font-bold text-white disabled:opacity-50 md:col-span-2">{busy ? 'Saving…' : 'Save draft'}</button></form></Card>;
}

function ProviderPanel({ data, onSaved, onError }: { data: Row | null; onSaved: () => Promise<void>; onError: (value: string) => void }) {
  const [type, setType] = useState('email'); const [enabled, setEnabled] = useState(false); const [name, setName] = useState(''); const [reference, setReference] = useState('');
  async function save(event: FormEvent) { event.preventDefault(); onError(''); try { await apiFetch(`/v1/admin/communications/providers/${type}`, { method: 'PATCH', body: JSON.stringify({ enabled, provider_name: name || null, configuration_reference: reference || null }) }); await onSaved(); } catch (e) { onError(e instanceof Error ? e.message : 'Unable to save provider settings.'); } }
  return <Card className="mt-6"><div className="flex items-center gap-2"><AlertTriangle className="h-5 w-5 text-ybc-gold" /><p className="text-sm text-slate-600 dark:text-slate-300">Provider settings store only a reference to an external secret. This local workflow never sends a real message.</p></div><form onSubmit={save} className="mt-4 grid gap-3 md:grid-cols-4"><select value={type} onChange={e => setType(e.target.value)} className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><option>email</option><option>sms</option><option>push</option></select><input value={name} onChange={e => setName(e.target.value)} placeholder="Provider name" className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" /><input value={reference} onChange={e => setReference(e.target.value)} placeholder="Secret reference, not secret" className="rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900" /><button className="rounded-lg bg-ybc-red px-4 py-2 text-sm font-bold text-white">Save pending config</button></form><pre className="mt-4 overflow-auto rounded-lg bg-slate-50 p-3 text-xs dark:bg-slate-900">{JSON.stringify(data, null, 2)}</pre></Card>;
}

function ReportSummary({ data }: { data: Row | null }) { return <Card className="mt-6"><h2 className="font-bold text-ybc-burgundy dark:text-white">Delivery metrics</h2><p className="mt-1 text-sm text-slate-500">Rates are null when there is no denominator; suppressed and failed deliveries are not counted as delivered.</p><pre className="mt-4 overflow-auto rounded-lg bg-slate-50 p-4 text-xs dark:bg-slate-900">{JSON.stringify(data, null, 2)}</pre></Card>; }
