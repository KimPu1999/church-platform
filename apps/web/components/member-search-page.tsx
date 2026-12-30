'use client';

import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { CalendarDays, Megaphone, Search, Video } from 'lucide-react';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type SearchResult = { id: number; title: string; excerpt?: string | null; published_at?: string | null; starts_at?: string; location?: string | null; speaker?: string | null; preached_on?: string | null };
type SearchData = { announcements: SearchResult[]; events: SearchResult[]; sermons: SearchResult[] };

export function MemberSearchPage() {
  const params = useSearchParams();
  const query = params?.get('q')?.trim() ?? '';
  const [data, setData] = useState<SearchData | null>(null);
  const [error, setError] = useState('');

  useEffect(() => {
    if (query.length < 2) { setData(null); return; }
    setError('');
    void apiFetch<{ data: SearchData }>(`/v1/member/search?q=${encodeURIComponent(query)}`)
      .then((response) => setData(response.data))
      .catch((reason: unknown) => setError(reason instanceof Error ? reason.message : 'Unable to search member resources.'));
  }, [query]);

  const total = data ? data.announcements.length + data.events.length + data.sermons.length : 0;
  return <main className="min-h-[calc(100vh-74px)] bg-[#F5F7FB] px-4 py-7 dark:bg-[#0B1220] sm:px-6 lg:px-8"><div className="mx-auto max-w-[1100px]">
    <p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-red">YBC Member Portal</p>
    <h1 className="mt-2 text-3xl font-extrabold text-ybc-black dark:text-white">Search member resources</h1>
    <p className="mt-2 text-sm text-ybc-muted dark:text-slate-300">Search approved announcements, upcoming events and published sermons.</p>
    <div className="mt-5 flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-[#141F30]"><Search className="h-5 w-5 text-ybc-muted" /><span className="font-semibold text-ybc-black dark:text-white">{query || 'Enter at least two characters'}</span></div>
    {error && <p role="alert" className="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-700">{error}</p>}
    {!error && query.length < 2 && <Card className="mt-5"><p className="text-sm text-ybc-muted">Use the search field in the header to find church resources.</p></Card>}
    {data && <div className="mt-6 space-y-6"><p className="text-sm text-ybc-muted">{total ? `${total} result${total === 1 ? '' : 's'} found` : 'No approved resources matched your search.'}</p><ResultGroup title="Announcements" icon={<Megaphone />} items={data.announcements} href={(item) => `/member/announcements/${item.id}`} detail={(item) => item.excerpt || (item.published_at ? new Date(item.published_at).toLocaleDateString() : 'Published announcement')} /><ResultGroup title="Events" icon={<CalendarDays />} items={data.events} href={(item) => `/member/events/${item.id}`} detail={(item) => `${item.starts_at ? new Date(item.starts_at).toLocaleString() : 'Date not published'} · ${item.location || 'Church campus'}`} /><ResultGroup title="Sermons" icon={<Video />} items={data.sermons} href={(item) => `/member/sermons/${item.id}`} detail={(item) => `${item.speaker || 'Church teaching'}${item.preached_on ? ` · ${item.preached_on}` : ''}`} /></div>}
  </div></main>;
}

function ResultGroup({ title, icon, items, href, detail }: { title: string; icon: React.ReactNode; items: SearchResult[]; href: (item: SearchResult) => string; detail: (item: SearchResult) => string }) {
  if (!items.length) return null;
  return <section><h2 className="mb-3 flex items-center gap-2 text-xl font-extrabold text-ybc-black dark:text-white"><span className="text-ybc-red">{icon}</span>{title}</h2><div className="grid gap-3 md:grid-cols-2">{items.map((item) => <Link key={item.id} href={href(item)} className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-ybc-red hover:shadow-md dark:border-white/10 dark:bg-[#141F30]"><p className="font-bold text-ybc-black dark:text-white">{item.title}</p><p className="mt-2 line-clamp-2 text-sm text-ybc-muted dark:text-slate-300">{detail(item)}</p></Link>)}</div></section>;
}
