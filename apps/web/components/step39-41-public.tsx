'use client';

import { FormEvent, useEffect, useState } from 'react';
import Link from 'next/link';
import { CalendarDays, Play, Send } from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';
import { PageBanner, PublicShell, SectionHeading } from '@/components/site';

type Props = { slug?: string; id?: string };
type Album = { id: number; slug: string; title: string; photo_count?: number };
type Video = { id: number; slug: string; title: string; description?: string | null; thumbnail_url?: string | null; video_url?: string | null; preached_on?: string | null };
type Article = { id: number; slug: string; title: string; excerpt?: string | null; published_at?: string | null; category?: string | null };
const dateText = (value?: string | null) => value ? new Intl.DateTimeFormat('en-US', { dateStyle: 'medium' }).format(new Date(value)) : 'Date not specified';

export function GalleryPhotoPage({ id }: Props) {
  const [photo, setPhoto] = useState<{ caption?: string; alt_text?: string; album_title?: string; album_slug?: string; media_url?: string } | null>(null);
  const [error, setError] = useState('');
  useEffect(() => { void apiFetch<{ data: typeof photo; media_url: string }>('/v1/public/gallery/photos/' + id).then(result => setPhoto({ ...result.data, media_url: result.media_url })).catch(() => setError('This photo is not publicly available.')); }, [id]);
  return <PublicShell><PageBanner eyebrow="YBC GALLERY" title={photo?.album_title ?? (error ? 'Photo unavailable' : 'Loading photo…')} description={photo?.caption ?? ''} /><main className="mx-auto max-w-5xl px-5 py-14 lg:px-8">{error ? <Card className="py-14 text-center text-sm text-red-700">{error}</Card> : photo ? <figure><img src={photo.media_url} alt={photo.alt_text ?? photo.caption ?? 'YBC church photo'} className="mx-auto max-h-[75vh] rounded-2xl object-contain shadow-xl" /><figcaption className="mt-5 text-center text-sm text-slate-500">{photo.caption}</figcaption>{photo.album_slug && <Link className="mt-5 block text-center font-bold text-ybc-red" href={'/gallery/' + photo.album_slug}>Back to album</Link>}</figure> : <Card className="h-64 animate-pulse" />}</main></PublicShell>;
}

export function GalleryVideosPage() {
  const [videos, setVideos] = useState<Video[]>([]);
  useEffect(() => { void apiFetch<{ data: { data?: Video[] } }>('/v1/public/gallery/videos?per_page=30').then(result => setVideos(result.data?.data ?? [])); }, []);
  return <PublicShell><PageBanner eyebrow="YBC MEDIA" title="Video Library" description="Watch sermons and ministry video published by Yangon Baptist Church." /><main className="mx-auto max-w-7xl px-5 py-14 lg:px-8"><SectionHeading eyebrow="Published videos" title="Watch and reflect" /><div className="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">{videos.map(video => <Link key={video.id} href={'/gallery/videos/' + video.slug}><Card className="h-full transition hover:-translate-y-1 hover:border-ybc-red"><div className="grid aspect-video place-items-center overflow-hidden rounded-xl bg-ybc-navy">{video.thumbnail_url ? <img src={video.thumbnail_url} alt="" className="h-full w-full object-cover" /> : <Play className="h-12 w-12 text-ybc-yellow" />}</div><h2 className="mt-4 text-xl font-bold">{video.title}</h2><p className="mt-2 text-sm text-slate-500">{dateText(video.preached_on)}</p><p className="mt-3 line-clamp-3 text-sm leading-6 text-slate-500">{video.description}</p></Card></Link>)}</div>{!videos.length && <Card className="mt-8 py-14 text-center text-sm text-slate-500">No published videos are available yet.</Card>}</main></PublicShell>;
}

export function GalleryVideoPage({ slug }: Props) {
  const [video, setVideo] = useState<Video | null>(null);
  useEffect(() => { void apiFetch<{ data: Video }>('/v1/public/gallery/videos/' + encodeURIComponent(slug ?? '')).then(result => setVideo(result.data)); }, [slug]);
  return <PublicShell><PageBanner eyebrow="YBC MEDIA" title={video?.title ?? 'Video'} description={video?.description ?? ''} /><main className="mx-auto max-w-4xl px-5 py-14 lg:px-8">{video?.video_url ? <div className="aspect-video overflow-hidden rounded-2xl bg-black"><iframe className="h-full w-full" src={video.video_url} title={video.title} allowFullScreen /></div> : <Card className="py-14 text-center text-sm text-slate-500">This video is not ready for playback.</Card>}</main></PublicShell>;
}

export function NewsCategoryPage({ slug }: Props) { return <NewsFilteredPage title="News category" query={'category=' + encodeURIComponent(slug ?? '')} />; }
export function NewsArchivePage() { return <NewsFilteredPage title="News archive" query="archive=1" />; }
function NewsFilteredPage({ title, query }: { title: string; query: string }) {
  const [items, setItems] = useState<Article[]>([]);
  useEffect(() => { void apiFetch<{ data: { data?: Article[] } }>('/v1/public/news?per_page=50&' + query).then(result => setItems(result.data?.data ?? [])); }, [query]);
  return <PublicShell><PageBanner eyebrow="YBC PUBLICATIONS" title={title} description="Approved church news and updates." /><main className="mx-auto max-w-6xl px-5 py-14 lg:px-8"><div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{items.map(item => <Link key={item.id} href={'/news/' + item.slug}><Card className="h-full hover:border-ybc-red"><p className="text-xs font-bold uppercase text-ybc-red">{item.category ?? 'Church news'}</p><h2 className="mt-2 text-xl font-bold">{item.title}</h2><p className="mt-3 text-sm text-slate-500">{dateText(item.published_at)}</p><p className="mt-3 text-sm leading-6 text-slate-500">{item.excerpt}</p></Card></Link>)}</div>{!items.length && <Card className="py-14 text-center text-sm text-slate-500">No matching published news was found.</Card>}</main></PublicShell>;
}

export function MinistryEventsPage({ slug }: Props) {
  const [events, setEvents] = useState<Array<{ id: number; title: string; starts_at: string; location?: string }>>([]);
  useEffect(() => { void apiFetch<{ data: { data?: Array<{ id: number; title: string; starts_at: string; location?: string }> } }>('/v1/public/ministries/' + encodeURIComponent(slug ?? '') + '/events').then(result => setEvents(result.data?.data ?? [])); }, [slug]);
  return <PublicShell><PageBanner eyebrow="MINISTRY EVENTS" title="Gather with us" description="Upcoming public events from this ministry." /><main className="mx-auto max-w-5xl px-5 py-14 lg:px-8"><div className="space-y-4">{events.map(event => <Card key={event.id}><CalendarDays className="mr-3 inline h-5 w-5 text-ybc-red" /><strong>{event.title}</strong><p className="mt-2 text-sm text-slate-500">{dateText(event.starts_at)} · {event.location ?? 'Location to be announced'}</p></Card>)}</div>{!events.length && <Card className="py-14 text-center text-sm text-slate-500">No upcoming public events are scheduled.</Card>}</main></PublicShell>;
}

export function MinistryLeadersPage({ slug }: Props) {
  const [leaders, setLeaders] = useState<Array<{ first_name: string; last_name: string; role: string }>>([]);
  useEffect(() => { void apiFetch<{ data: Array<{ first_name: string; last_name: string; role: string }> }>('/v1/public/ministries/' + encodeURIComponent(slug ?? '') + '/leaders').then(result => setLeaders(result.data ?? [])); }, [slug]);
  return <PublicShell><PageBanner eyebrow="MINISTRY LEADERSHIP" title="People serving this ministry" description="" /><main className="mx-auto max-w-5xl px-5 py-14 lg:px-8"><div className="grid gap-4 sm:grid-cols-2">{leaders.map((leader, index) => <Card key={index}><h2 className="text-xl font-bold">{leader.first_name} {leader.last_name}</h2><p className="mt-2 text-sm text-ybc-red">{leader.role}</p></Card>)}</div>{!leaders.length && <Card className="py-14 text-center text-sm text-slate-500">Leadership profiles will be published by the church office.</Card>}</main></PublicShell>;
}

export function MinistryJoinPage({ slug }: Props) {
  const [message, setMessage] = useState('');
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); setMessage(''); try { await apiFetch('/v1/public/ministries/' + encodeURIComponent(slug ?? '') + '/interest', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(event.currentTarget).entries())) }); setMessage('Thank you. The ministry team will contact you.'); event.currentTarget.reset(); } catch (error) { setMessage(error instanceof Error ? error.message : 'Unable to submit your interest.'); } }
  return <PublicShell><PageBanner eyebrow="JOIN A MINISTRY" title="Find your place to serve" description="Tell the ministry team how to reach you." /><main className="mx-auto max-w-xl px-5 py-14 lg:px-8"><Card><form onSubmit={submit} className="space-y-4"><input required name="name" placeholder="Your name" className="w-full rounded-lg border px-3 py-3" /><input required name="email" type="email" placeholder="Email address" className="w-full rounded-lg border px-3 py-3" /><input name="phone" placeholder="Phone (optional)" className="w-full rounded-lg border px-3 py-3" /><textarea name="message" placeholder="How would you like to participate?" rows={5} className="w-full rounded-lg border px-3 py-3" /><button className="rounded-lg bg-ybc-red px-4 py-3 font-bold text-white"><Send className="mr-2 inline h-4 w-4" />Send interest</button>{message && <p role="status" className="text-sm text-slate-600">{message}</p>}</form></Card></main></PublicShell>;
}
