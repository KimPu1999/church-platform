'use client';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { ArrowLeft, CircleDot } from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';
type HistoryItem = { id: number; title: string; event_type: string; effective_date?: string; description?: string };
export default function MemberHistoryPage() { const { id } = useParams<{ id: string }>(); const [items, setItems] = useState<HistoryItem[]>([]); useEffect(() => { void apiFetch<{ data: { data: HistoryItem[] } }>(`/v1/admin/members/${id}/history`).then(result => setItems(result.data.data)); }, [id]); return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-3xl"><Link href={`/admin/members/${id}`} className="text-sm font-semibold text-slate-500"><ArrowLeft className="mr-2 inline h-4 w-4" />Back to profile</Link><h1 className="mt-5 font-serif text-3xl font-bold text-navy dark:text-white">Membership history</h1><p className="mt-2 text-sm text-slate-500">Effective dates and recorded changes are preserved separately.</p><Card className="mt-7"><div className="space-y-6">{items.length ? items.map(item => <div key={item.id} className="flex gap-4"><CircleDot className="mt-1 h-5 w-5 shrink-0 text-gold" /><div><p className="font-bold text-navy dark:text-white">{item.title}</p><p className="mt-1 text-xs text-slate-400">{item.effective_date && new Date(item.effective_date).toLocaleDateString()} · {item.event_type}</p>{item.description && <p className="mt-2 text-sm text-slate-500">{item.description}</p>}</div></div>) : <p className="py-10 text-center text-sm text-slate-500">No history has been recorded yet.</p>}</div></Card></div></main>; }
