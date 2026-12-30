'use client';

import Link from 'next/link';
import { AudioLines, BarChart3, CalendarDays, Clapperboard, Headphones, Radio, RefreshCw, ShieldAlert, Video } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type Dashboard = { sermon_videos:number; sermon_audio:number; published_sermons:number; media_files:number; upcoming_livestreams:number; active_livestreams:number; podcast_episodes:number; video_views:number; audio_plays:number; pending_reviews:number; failed_jobs:number };

export function MediaDashboard() {
  const [data, setData] = useState<Dashboard | null>(null); const [error, setError] = useState(''); const [loading, setLoading] = useState(true);
  const load = async () => { setLoading(true); try { setData((await apiFetch<{data:Dashboard}>('/v1/media/dashboard')).data); setError(''); } catch (e) { setError(e instanceof Error ? e.message : 'Media data is unavailable.'); } finally { setLoading(false); } };
  useEffect(() => { void load(); }, []);
  const cards: [string, keyof Dashboard][] = [['Sermon videos','sermon_videos'],['Sermon audio','sermon_audio'],['Published sermons','published_sermons'],['Media files','media_files'],['Upcoming livestreams','upcoming_livestreams'],['Active livestreams','active_livestreams'],['Podcast episodes','podcast_episodes'],['Pending reviews','pending_reviews']];
  const shortcuts: [string, string, LucideIcon][] = [['Media library','/media/library',Clapperboard],['Livestreams','/media/livestreams',Radio],['Sermons','/media/sermons',Video],['Audio library','/media/audio',Headphones],['Podcasts','/media/podcasts',AudioLines],['Publishing calendar','/media/calendar',CalendarDays],['Analytics','/media/analytics',BarChart3],['Media settings','/media/settings',Clapperboard]];
  return <main className="min-h-screen bg-[#f6f8fb] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-7xl"><header className="flex items-end justify-between gap-4"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church media</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">Media dashboard</h1><p className="mt-2 text-sm text-slate-500">Manage sermons, livestreams, audio, podcasts and publishing rights.</p></div><button onClick={()=>void load()} className="rounded-xl bg-ybc-burgundy px-4 py-3 text-sm font-bold text-white"><RefreshCw className="mr-2 inline h-4 w-4"/>Refresh</button></header>{error&&<Card className="mt-6 border-red-200 bg-red-50 text-red-700"><ShieldAlert className="mr-2 inline h-5 w-5"/>{error}</Card>}<div className="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">{cards.map(([label,key])=><Card key={key}><Video className="h-6 w-6 text-ybc-gold"/><p className="mt-4 text-sm text-slate-500">{label}</p><p className="mt-1 text-3xl font-bold text-ybc-burgundy dark:text-white">{loading?'…':Number(data?.[key]??0).toLocaleString()}</p></Card>)}</div><div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">{shortcuts.map(([label,href,Icon])=><Link key={href} href={href} className="rounded-2xl border border-slate-200 bg-white p-5 font-bold text-ybc-burgundy hover:border-ybc-gold dark:border-slate-800 dark:bg-slate-900 dark:text-white"><Icon className="mb-4 h-5 w-5 text-ybc-gold"/>{label}</Link>)}</div></div></main>;
}

export function MediaPlaceholder({ title }: { title:string }) { return <main className="min-h-screen bg-[#f6f8fb] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-5xl"><Link href="/media" className="text-sm font-bold text-slate-500">← Back to media</Link><Card className="mt-6"><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church media</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{title}</h1><p className="mt-3 text-sm text-slate-500">This protected media workspace uses existing sermon, gallery, member and storage records. External provider integrations remain disabled until authorized credentials are configured.</p></Card></div></main>; }
