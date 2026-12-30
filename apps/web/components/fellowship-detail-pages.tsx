// @ts-nocheck
'use client';

import Link from 'next/link';
import { ArrowLeft, RefreshCw } from 'lucide-react';
import { useParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

const config = {
  members: { title: 'Fellowship Members', endpoint: 'members', columns: [['member.first_name', 'Member'], ['role', 'Role'], ['year', 'Year'], ['starts_on', 'Started'], ['status', 'Status']] },
  leaders: { title: 'Fellowship Leadership', endpoint: 'leaders', columns: [['member.first_name', 'Leader'], ['role', 'Role'], ['starts_on', 'Started'], ['ends_on', 'Ended'], ['status', 'Status']] },
  meetings: { title: 'Fellowship Meetings', endpoint: 'meetings', columns: [['title', 'Meeting'], ['meeting_date', 'Date'], ['location', 'Location'], ['status', 'Status']] },
  activities: { title: 'Fellowship Activities', endpoint: 'activities', columns: [['title', 'Activity'], ['category', 'Category'], ['starts_on', 'Date'], ['location', 'Location'], ['status', 'Status']] },
  reports: { title: 'Fellowship Reports', endpoint: 'reports', columns: [['title', 'Report'], ['report_type', 'Type'], ['reporting_period', 'Period'], ['status', 'Status']] },
  history: { title: 'Fellowship History', endpoint: 'history', columns: [['event_type', 'Event'], ['title', 'Description'], ['effective_date', 'Effective date'], ['created_at', 'Recorded']] },
  schedule: { title: 'Meeting Schedules', endpoint: 'schedules', columns: [['title', 'Schedule'], ['meeting_day', 'Day'], ['frequency', 'Frequency'], ['starts_at', 'Starts'], ['venue', 'Venue'], ['status', 'Status']] },
} as const;

function value(row: any, path: string) { return path.split('.').reduce((current, key) => current?.[key], row) ?? '—'; }

export function FellowshipDetailPage({ resource }: { resource: keyof typeof config }) {
  const { id } = useParams<{ id: string }>(); const [rows, setRows] = useState<any[]>([]); const [error, setError] = useState(''); const [loading, setLoading] = useState(true); const current = config[resource];
  const load = () => { setLoading(true); setError(''); void apiFetch<{ data: any }>(`/v1/admin/fellowships/${id}/${current.endpoint}`).then((response) => setRows(response.data?.data ?? response.data ?? [])).catch((reason: unknown) => setError(reason instanceof Error ? reason.message : 'Fellowship records unavailable.')).finally(() => setLoading(false)); };
  useEffect(load, [id, current.endpoint]);
  return <main className="min-h-screen bg-[#F1F2F3] px-5 py-8 dark:bg-ybc-black"><div className="mx-auto max-w-7xl"><Link href={`/admin/fellowships/${id}`} className="text-sm font-bold text-ybc-muted"><ArrowLeft className="mr-2 inline h-4 w-4" />Back to fellowship</Link><div className="mt-5 flex items-end justify-between gap-4"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-red">Fellowship administration</p><h1 className="mt-2 text-3xl font-extrabold text-ybc-black dark:text-white">{current.title}</h1><p className="mt-2 text-sm text-ybc-muted">Records are scoped to this fellowship and protected by backend permissions.</p></div><button onClick={load} className="rounded-lg border border-[#D5D7DA] bg-white p-3 text-ybc-red"><RefreshCw className={loading ? 'animate-spin' : ''} /></button></div>{error && <Card className="mt-6 border-red-200 bg-red-50 text-sm text-red-700">{error}</Card>}<Card className="mt-6 overflow-x-auto p-0"><table className="w-full min-w-[720px] text-left text-sm"><thead className="bg-[#E5E6E8]"><tr>{current.columns.map(([, label]) => <th key={label} className="px-5 py-3 font-bold">{label}</th>)}</tr></thead><tbody>{rows.map((row) => <tr key={row.id} className="border-b border-[#D5D7DA]"><>{current.columns.map(([path]) => <td key={path} className="px-5 py-4">{String(value(row, path))}</td>)}</></tr>)}{!loading && !rows.length && <tr><td colSpan={current.columns.length} className="px-5 py-12 text-center text-ybc-muted">No records are available for this fellowship.</td></tr>}</tbody></table></Card></div></main>;
}
