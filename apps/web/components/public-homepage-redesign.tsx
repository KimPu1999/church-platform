'use client';

import Link from 'next/link';
import { CalendarDays, Church, Clock3, HeartHandshake, Image as ImageIcon, MapPin, PlayCircle, UsersRound } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { apiFetch } from '@/lib/api';
import { assetUrl, useBranding } from '@/components/branding';
import { ContactStrip, DatePill, PublicShell, SectionHeading } from '@/components/site';

type WebsiteData = { settings?: Record<string, any>; homepage?: HomepageSection[]; services?: Service[] };
type HomepageSection = { section_key: string; title?: string | null; content?: Record<string, any> | null };
type Service = { id: number; name?: string | null; day_name?: string | null; day_of_week?: string | number | null; starts_at?: string | null; ends_at?: string | null; location?: string | null; description?: string | null };
type Announcement = { id: number; slug: string; title: string; myanmar_title?: string | null; excerpt?: string | null; published_at?: string | null; category?: string | null };
type Event = { id: number; slug?: string; title: string; title_my?: string | null; starts_at: string; location?: string | null; description?: string | null; cover_url?: string | null };
type Sermon = { id: number; slug?: string; title: string; speaker?: string | null; preacher?: string | null; scripture_reference?: string | null; preached_on?: string | null; cover_url?: string | null; thumbnail_url?: string | null };
type Fellowship = { id: number; slug?: string; name: string; myanmar_name?: string | null; description?: string | null; cover_url?: string | null; meeting_day?: string | null; meeting_location?: string | null };
type Ministry = { id: number; name: string; description?: string | null; cover_url?: string | null; code?: string | null };
type Album = { id: number; slug?: string; title: string; cover_url?: string | null; thumbnail_url?: string | null; photo_count?: number | null };

type PublicPayload<T> = { data: T };

function list<T>(value: any): T[] {
  if (Array.isArray(value)) return value;
  if (Array.isArray(value?.data)) return value.data;
  if (Array.isArray(value?.data?.data)) return value.data.data;
  return [];
}

function datePart(value?: string | null): string | null {
  if (!value) return null;
  const match = value.match(/^\d{4}-\d{2}-\d{2}/);
  return match?.[0] ?? null;
}

function formatDateTime(value?: string | null): string {
  if (!value) return 'Date to be announced';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleString('en-US', { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function formatTime(value?: string | null): string | null {
  if (!value) return null;
  const date = new Date(`1970-01-01T${value}`);
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}

export function PublicHomepageRedesign() {
  const { branding } = useBranding();
  const [website, setWebsite] = useState<WebsiteData | null>(null);
  const [announcements, setAnnouncements] = useState<Announcement[]>([]);
  const [events, setEvents] = useState<Event[]>([]);
  const [sermons, setSermons] = useState<Sermon[]>([]);
  const [fellowships, setFellowships] = useState<Fellowship[]>([]);
  const [ministries, setMinistries] = useState<Ministry[]>([]);
  const [albums, setAlbums] = useState<Album[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    const load = async () => {
      const results = await Promise.allSettled([
        apiFetch<PublicPayload<WebsiteData>>('/v1/public/website'),
        apiFetch<PublicPayload<any>>('/v1/public/announcements?per_page=3'),
        apiFetch<PublicPayload<any>>('/v1/public/events?per_page=3'),
        apiFetch<PublicPayload<any>>('/v1/public/sermons?per_page=1'),
        apiFetch<PublicPayload<any>>('/v1/public/fellowships?per_page=4'),
        apiFetch<PublicPayload<any>>('/v1/public/ministries'),
        apiFetch<PublicPayload<any>>('/v1/public/gallery/featured'),
      ]);
      if (!active) return;
      const value = <T,>(index: number): T | null => results[index].status === 'fulfilled' ? (results[index] as PromiseFulfilledResult<PublicPayload<T>>).value.data : null;
      const site = value<WebsiteData>(0);
      setWebsite(site);
      setAnnouncements(list<Announcement>(value(1)));
      setEvents(list<Event>(value(2)));
      setSermons(list<Sermon>(value(3)));
      setFellowships(list<Fellowship>(value(4)));
      setMinistries(list<Ministry>(value(5)));
      setAlbums(list<Album>(value(6)));
      if (!site) setError('The public website content is temporarily unavailable.');
      setLoading(false);
    };
    void load().catch(() => { if (active) { setLoading(false); setError('The public website content is temporarily unavailable.'); } });
    return () => { active = false; };
  }, []);

  const section = (key: string) => website?.homepage?.find((item) => item.section_key === key);
  const hero = section('hero');
  const heroImage = hero?.content?.image_url || hero?.content?.background_image_url || hero?.content?.cover_url;
  const publicSettings = website?.settings?.public ?? {};
  const welcome = section('welcome') ?? section('about');
  const learning = section('learning') ?? section('sunday_school');

  return <PublicShell><main className="bg-[var(--site-bg)] text-[var(--site-text)]">
    {error && <div role="status" className="border-b border-red-200 bg-red-50 px-5 py-3 text-center text-sm text-red-700">{error}</div>}
    <Hero brandingName={branding.church_name} title={hero?.content?.title} subtitle={hero?.content?.subtitle} image={heroImage} />
    <ServiceTimes services={website?.services ?? []} address={publicSettings.address} loading={loading} />
    <WelcomeSection title={welcome?.title} content={welcome?.content} />
    <section className="mx-auto max-w-[1672px] px-5 py-14 lg:px-10"><SectionHeading eyebrow="Gather with us" title="Upcoming events" description="See what is happening across the church community." href="/events" /><EventCards events={events} /></section>
    <LatestSermon sermon={sermons[0]} />
    <CommunitySection fellowships={fellowships} ministries={ministries} />
    <section className="mx-auto grid max-w-[1672px] gap-6 px-5 py-14 lg:grid-cols-2 lg:px-10"><AnnouncementPanel announcements={announcements} /><LearningCard section={learning} /></section>
    <GallerySection albums={albums} />
    <PrayerGivingVisit address={publicSettings.address} />
    <ContactStrip />
  </main></PublicShell>;
}

function Hero({ brandingName, title, subtitle, image }: { brandingName: string; title?: string | null; subtitle?: string | null; image?: string | null }) {
  const background = assetUrl(image ?? null);
  const [imageFailed, setImageFailed] = useState(false);
  const usableBackground = background && !imageFailed ? background : null;
  return <section className="relative overflow-hidden bg-[#0F172A]" style={{ backgroundColor: '#0F172A' }}>
    {usableBackground && <img src={usableBackground} alt="" aria-hidden="true" loading="eager" onError={() => setImageFailed(true)} className="absolute inset-0 h-full w-full object-cover" />}
    <div className="absolute inset-0 bg-[linear-gradient(90deg,rgba(15,23,42,.97),rgba(15,23,42,.78)_52%,rgba(127,29,29,.58))]" aria-hidden="true" />
    <div className="relative mx-auto flex min-h-[560px] max-w-[1672px] items-center px-5 py-20 lg:px-10"><div className="max-w-3xl text-white"><p className="inline-flex rounded-full bg-ybc-yellow px-4 py-2 text-xs font-extrabold uppercase tracking-[.2em] text-ybc-black">Welcome to YBC</p><h1 className="mt-6 font-serif text-5xl font-bold leading-[1.02] md:text-7xl">{title || brandingName}</h1><p className="mt-6 max-w-2xl text-lg leading-8 text-[#E2E8F0] md:text-2xl">{subtitle || 'A place to worship, belong, grow and serve.'}</p><div className="mt-9 flex flex-wrap gap-3"><Link href="/visit" className="inline-flex items-center gap-2 rounded-lg border border-[#C8102E] bg-[#C8102E] px-5 py-3.5 text-sm font-bold text-white shadow-lg transition hover:bg-[#A50D25] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5C542]"><MapPin className="h-5 w-5" />Plan Your Visit</Link><Link href="/services" className="inline-flex items-center gap-2 rounded-lg border border-white/80 bg-white/10 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5C542]"><Church className="h-5 w-5" />Worship Services</Link><Link href="/sermons" className="inline-flex items-center gap-2 rounded-lg border border-white/70 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5C542]"><PlayCircle className="h-5 w-5" />Latest Sermon</Link></div></div></div>
  </section>;
}

function ServiceTimes({ services, address, loading }: { services: Service[]; address?: string; loading: boolean }) {
  return <section className="relative z-10 -mt-8 px-5 lg:px-10"><div className="mx-auto grid max-w-[1400px] gap-3 md:grid-cols-2 lg:grid-cols-3"><div className="rounded-2xl border border-[var(--site-border)] bg-[var(--site-surface)] p-6 shadow-xl"><div className="flex items-start gap-4"><span className="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-ybc-red text-white"><Church className="h-6 w-6" /></span><div><p className="text-xs font-bold uppercase tracking-[.18em] text-ybc-red">Worship</p>{loading ? <p className="mt-2 h-5 w-32 animate-pulse rounded bg-slate-200 dark:bg-slate-700" /> : services.length ? <div className="mt-2 grid gap-1 text-sm font-bold text-[var(--site-text)]">{services.slice(0, 2).map((service) => <span key={service.id}>{service.day_name || service.day_of_week || 'Service'} · {formatTime(service.starts_at) || 'Time available from the church office'}</span>)}</div> : <p className="mt-2 text-sm text-[var(--site-muted)]">Service times will be published here.</p>}</div></div></div><div className="rounded-2xl border border-[var(--site-border)] bg-[var(--site-surface)] p-6 shadow-xl"><div className="flex items-start gap-4"><span className="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-ybc-yellow text-ybc-black"><Clock3 className="h-6 w-6" /></span><div><p className="text-xs font-bold uppercase tracking-[.18em] text-ybc-red">Weekly rhythm</p><p className="mt-2 text-sm leading-6 text-[var(--site-muted)]">{services.length > 2 ? `${services.length} public services are available.` : 'Join us for worship and fellowship.'}</p><Link href="/services" className="mt-2 inline-block text-sm font-bold text-ybc-red hover:underline">View worship schedule →</Link></div></div></div><div className="rounded-2xl border border-[var(--site-border)] bg-[var(--site-surface)] p-6 shadow-xl"><div className="flex items-start gap-4"><span className="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-ybc-red text-white"><MapPin className="h-6 w-6" /></span><div><p className="text-xs font-bold uppercase tracking-[.18em] text-ybc-red">Find us</p><p className="mt-2 text-sm leading-6 text-[var(--site-muted)]">{address || 'Location available from the church office'}</p><Link href="/visit" className="mt-2 inline-block text-sm font-bold text-ybc-red hover:underline">Plan your visit →</Link></div></div></div></div></section>;
}

function WelcomeSection({ title, content }: { title?: string | null; content?: Record<string, any> | null }) {
  return <section className="mx-auto grid max-w-[1200px] gap-8 px-5 py-20 text-center lg:px-10"><div><p className="text-xs font-bold uppercase tracking-[.25em] text-ybc-red">Welcome to our church</p><h2 className="mt-3 text-3xl font-extrabold md:text-5xl">{title || 'You are welcome here'}</h2><div className="mx-auto mt-5 h-2 w-[70px] rounded-full bg-ybc-yellow" /></div><p className="mx-auto max-w-3xl text-base leading-8 text-ybc-muted dark:text-slate-300">{content?.body || content?.description || content?.text || 'Yangon Baptist Church welcomes you to worship, connect with others and discover ways to grow and serve. Church information and updates are published by the church office.'}</p><Link href="/about" className="mx-auto inline-flex rounded-lg border-2 border-ybc-red px-5 py-3 text-sm font-bold text-ybc-red hover:bg-ybc-red hover:text-white">Learn about YBC →</Link></section>;
}

function EventCards({ events }: { events: Event[] }) {
  if (!events.length) return <Empty text="No public upcoming events are available." />;
  return <div className="grid gap-5 md:grid-cols-3">{events.map((event) => <Link href={event.slug ? `/events/${event.slug}` : '/events'} key={event.id} className="group overflow-hidden rounded-2xl border border-[#D5D7DA] bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg dark:border-slate-700 dark:bg-slate-900"><div className="relative h-44 bg-slate-100 dark:bg-slate-800">{event.cover_url ? <img src={assetUrl(event.cover_url) ?? undefined} alt="" className="h-full w-full object-cover transition group-hover:scale-105" /> : <div className="grid h-full place-items-center bg-gradient-to-br from-ybc-navy to-ybc-red text-white"><CalendarDays className="h-10 w-10" /></div>} {datePart(event.starts_at) && <div className="absolute left-4 top-4"><DatePill date={datePart(event.starts_at) as string} /></div>}</div><div className="p-5"><h3 className="text-lg font-extrabold text-ybc-black dark:text-white">{event.title}</h3><p className="mt-2 text-sm text-ybc-muted dark:text-slate-300">{formatDateTime(event.starts_at)}</p><p className="mt-2 truncate text-sm text-ybc-muted dark:text-slate-300"><MapPin className="mr-1 inline h-4 w-4" />{event.location || 'Location to be announced'}</p></div></Link>)}</div>;
}

function LatestSermon({ sermon }: { sermon?: Sermon }) {
  return <section className="bg-ybc-navy px-5 py-16 text-white lg:px-10"><div className="mx-auto grid max-w-[1672px] items-center gap-8 lg:grid-cols-[1fr_1.1fr]"><div><SectionHeading inverse eyebrow="Listen and reflect" title="Latest sermon" description="Find encouragement and teaching from the church's published sermon library." href="/sermons" />{sermon ? <div className="mt-6"><p className="text-xl font-bold">{sermon.title}</p><p className="mt-2 text-white/70">{sermon.speaker || sermon.preacher || 'Speaker information available on the sermon page'}{sermon.scripture_reference ? ` · ${sermon.scripture_reference}` : ''}</p><Link href={sermon.slug ? `/sermons/${sermon.slug}` : '/sermons'} className="mt-6 inline-flex items-center gap-2 rounded-lg bg-ybc-yellow px-5 py-3 text-sm font-bold text-ybc-black"><PlayCircle className="h-5 w-5" />Listen or watch</Link></div> : <p className="text-sm text-white/70">No published sermon is available yet.</p>}</div><div className="relative min-h-[250px] overflow-hidden rounded-2xl border border-white/15 bg-white/10">{sermon?.cover_url || sermon?.thumbnail_url ? <img src={assetUrl((sermon.cover_url || sermon.thumbnail_url) ?? null) ?? undefined} alt="" className="h-full min-h-[250px] w-full object-cover" /> : <div className="grid min-h-[250px] place-items-center"><PlayCircle className="h-20 w-20 text-ybc-yellow/80" /></div>}</div></div></section>;
}

function CommunitySection({ fellowships, ministries }: { fellowships: Fellowship[]; ministries: Ministry[] }) {
  return <section className="mx-auto max-w-[1672px] px-5 py-16 lg:px-10"><SectionHeading eyebrow="Find your place" title="Community and ministries" description="Explore the public fellowships and ministries published by YBC." href="/ministries" /><div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">{(fellowships.length ? fellowships : ministries).slice(0, 4).map((item: Fellowship | Ministry) => { const fellowship = 'name' in item && 'meeting_day' in item; const name = item.name; const href = fellowship && item.slug ? `/fellowships/${item.slug}` : '/ministries'; const image = item.cover_url; return <Link href={href} key={`${fellowship ? 'f' : 'm'}-${item.id}`} className="group overflow-hidden rounded-2xl border border-[#D5D7DA] bg-white dark:border-slate-700 dark:bg-slate-900"><div className="h-36 bg-gradient-to-br from-ybc-red to-ybc-navy">{image && <img src={assetUrl(image) ?? undefined} alt="" className="h-full w-full object-cover opacity-90 transition group-hover:scale-105" />}</div><div className="p-5"><div className="flex items-center gap-2 text-ybc-red"><UsersRound className="h-5 w-5" /><span className="text-xs font-bold uppercase tracking-wider">{fellowship ? 'Fellowship' : 'Ministry'}</span></div><h3 className="mt-2 font-extrabold text-ybc-black dark:text-white">{name}</h3><p className="mt-2 line-clamp-2 text-sm leading-6 text-ybc-muted dark:text-slate-300">{item.description || 'Learn more about this community.'}</p></div></Link>; })}</div>{!fellowships.length && !ministries.length && <Empty text="Public community information will be published here." />}</section>;
}

function AnnouncementPanel({ announcements }: { announcements: Announcement[] }) {
  return <section className="rounded-2xl border border-[#D5D7DA] bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900"><SectionHeading eyebrow="Stay connected" title="Church news" href="/announcements" /><div className="divide-y divide-[#D5D7DA] dark:divide-slate-700">{announcements.map((item) => <Link href={`/announcements/${item.slug}`} key={item.id} className="flex gap-3 py-4 first:pt-0"><span className="w-1 shrink-0 self-stretch rounded-full bg-ybc-yellow" /><span className="min-w-0"><span className="block font-bold text-ybc-black dark:text-white">{item.title}</span><span className="mt-1 block text-xs text-ybc-muted dark:text-slate-300">{item.category || 'Church update'}{item.published_at ? ` · ${new Date(item.published_at).toLocaleDateString()}` : ''}</span><span className="mt-1 block line-clamp-2 text-sm leading-6 text-ybc-muted dark:text-slate-300">{item.excerpt || 'Read the latest published church update.'}</span></span></Link>)}</div>{!announcements.length && <Empty text="No published announcements are available." />}</section>;
}

function LearningCard({ section }: { section?: HomepageSection }) {
  return <section className="rounded-2xl bg-ybc-yellow p-6 text-ybc-black"><p className="text-xs font-bold uppercase tracking-[.25em]">Grow together</p><h2 className="mt-3 text-3xl font-extrabold">{section?.title || 'Learning and discipleship'}</h2><p className="mt-4 max-w-xl leading-7">{section?.content?.description || section?.content?.body || 'Explore learning resources and church education opportunities published by YBC.'}</p><div className="mt-7 flex flex-wrap gap-3"><Link href="/library" className="rounded-lg bg-ybc-black px-4 py-3 text-sm font-bold text-white">Browse resources →</Link><Link href="/contact" className="rounded-lg border-2 border-ybc-black px-4 py-3 text-sm font-bold">Ask the church office</Link></div></section>;
}

function GallerySection({ albums }: { albums: Album[] }) {
  return <section className="bg-white px-5 py-16 dark:bg-slate-900 lg:px-10"><div className="mx-auto max-w-[1672px]"><SectionHeading eyebrow="Life together" title="Gallery" description="Browse approved public photo albums from church life." href="/gallery" />{albums.length ? <div className="grid gap-5 sm:grid-cols-3">{albums.slice(0, 3).map((album) => <Link href={album.slug ? `/gallery/${album.slug}` : '/gallery'} key={album.id} className="group relative h-56 overflow-hidden rounded-2xl bg-ybc-navy">{album.cover_url || album.thumbnail_url ? <img src={assetUrl((album.cover_url || album.thumbnail_url) ?? null) ?? undefined} alt="" className="h-full w-full object-cover opacity-80 transition group-hover:scale-105" /> : <div className="grid h-full place-items-center text-white"><ImageIcon className="h-12 w-12" /></div>}<div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-5 pt-12 text-white"><h3 className="font-bold">{album.title}</h3>{album.photo_count != null && <p className="mt-1 text-xs text-white/75">{album.photo_count} photos</p>}</div></Link>)}</div> : <Empty text="No public photo albums are available." />}</div></section>;
}

function PrayerGivingVisit({ address }: { address?: string }) {
  return <section className="mx-auto grid max-w-[1672px] gap-5 px-5 py-16 lg:grid-cols-3 lg:px-10"><ActionCard icon={<HeartHandshake />} title="Prayer" text="Share a prayer request with the church through the secure request form." href="/prayer-request" label="Send a prayer request" red /><ActionCard icon={<Church />} title="Give" text="Review the giving options configured by Yangon Baptist Church." href="/give" label="Giving information" /><ActionCard icon={<MapPin />} title="Plan your visit" text={address ? `Find us at ${address}.` : 'Get practical information before you visit YBC.'} href="/visit" label="Plan your visit" red /></section>;
}

function ActionCard({ icon, title, text, href, label, red = false }: { icon: ReactNode; title: string; text: string; href: string; label: string; red?: boolean }) {
  return <div className={`rounded-2xl p-7 ${red ? 'bg-ybc-red text-white' : 'border border-[#D5D7DA] bg-white text-ybc-black dark:border-slate-700 dark:bg-slate-900 dark:text-white'}`}><span className={`grid h-12 w-12 place-items-center rounded-xl ${red ? 'bg-white/15 text-ybc-yellow' : 'bg-ybc-yellow text-ybc-black'}`}>{icon}</span><h2 className="mt-5 text-2xl font-extrabold">{title}</h2><p className={`mt-3 text-sm leading-7 ${red ? 'text-white/80' : 'text-ybc-muted dark:text-slate-300'}`}>{text}</p><Link href={href} className={`mt-6 inline-block rounded-lg px-4 py-3 text-sm font-bold ${red ? 'bg-white text-ybc-red' : 'bg-ybc-red text-white'}`}>{label} →</Link></div>;
}

function Empty({ text }: { text: string }) { return <div className="rounded-xl border border-dashed border-[#D5D7DA] py-10 text-center text-sm text-ybc-muted dark:border-slate-700 dark:text-ybc-muted">{text}</div>; }
