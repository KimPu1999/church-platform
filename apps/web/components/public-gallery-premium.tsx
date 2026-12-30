'use client';

import { useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { Image as ImageIcon, Search, X } from 'lucide-react';
import { apiFetch, API_URL } from '@/lib/api';
import { Card } from '@/components/ui';
import { PageBanner, PublicShell, SectionHeading } from '@/components/site';

type Album = { id: number; slug: string; title: string; title_my?: string | null; description?: string | null; cover_url?: string | null; album_date?: string | null; photo_count?: number; category?: { name?: string | null } | null };
type Category = { id: number; name: string; myanmar_name?: string | null };
type Photo = { id: number; caption?: string | null; alt_text?: string | null; media?: { id: number } | null };

const mediaUrl = (id?: number | null) => id ? `${API_URL}/v1/public/gallery/media/${id}` : '';
const dateText = (value?: string | null) => value ? new Intl.DateTimeFormat('en-US', { dateStyle: 'medium' }).format(new Date(value)) : 'Date to be announced';

export function PublicGalleryPage({ initialCategory, initialYear }: { initialCategory?: string; initialYear?: string } = {}) {
  const [albums, setAlbums] = useState<Album[]>([]);
  const [featured, setFeatured] = useState<Album[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [search, setSearch] = useState('');
  const [category, setCategory] = useState('');
  const [year, setYear] = useState(initialYear ?? '');
  const [error, setError] = useState('');

  useEffect(() => {
    void Promise.all([
      apiFetch<{ data: Category[] }>('/v1/public/gallery/categories'),
      apiFetch<{ data: { data?: Album[] } }>('/v1/public/gallery/featured?per_page=3'),
    ]).then(([categoryResponse, featuredResponse]) => {
      setCategories(categoryResponse.data ?? []);
      setFeatured(featuredResponse.data?.data ?? []);
    }).catch(() => undefined);
  }, []);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      const params = new URLSearchParams({ per_page: '50' });
      if (search.trim()) params.set('search', search.trim());
      if (category) params.set('category_id', category);
      if (initialCategory) params.set('category_slug', initialCategory);
      if (/^\d{4}$/.test(year)) params.set('year', year);
      void apiFetch<{ data: { data?: Album[] } }>(`/v1/public/gallery/albums?${params}`)
        .then(response => { setAlbums(response.data?.data ?? []); setError(''); })
        .catch(() => setError('The gallery is temporarily unavailable. Please try again later.'));
    }, 220);
    return () => window.clearTimeout(timer);
  }, [category, initialCategory, search, year]);

  const visibleFeatured = useMemo(() => featured.filter(item => !search && !category && !year).slice(0, 3), [category, featured, search, year]);
  return <PublicShell>
    <PageBanner eyebrow="YBC PHOTO GALLERY" title="Church life, captured with care." description="Explore approved moments from worship, fellowship, ministry and celebrations at Yangon Baptist Church." />
    <main className="bg-[#F1F2F3] px-5 py-14 dark:bg-ybc-black lg:px-8">
      <div className="mx-auto max-w-7xl">
        {visibleFeatured.length > 0 && <section className="mb-14"><SectionHeading eyebrow="Featured albums" title="Moments worth remembering" description="Albums published by the church office." /><div className="grid gap-5 md:grid-cols-3">{visibleFeatured.map((album, index) => <AlbumCard key={album.id} album={album} featured={index === 0} />)}</div></section>}
        <SectionHeading eyebrow="Public gallery" title="Browse church moments" description="Only approved public albums and photos are displayed." />
        <div className="mb-8 grid gap-3 md:grid-cols-[1fr_220px_120px]">
          <label className="relative"><Search className="absolute left-3 top-3 h-4 w-4 text-slate-400" /><input value={search} onChange={event => setSearch(event.target.value)} placeholder="Search albums..." className="w-full rounded-xl border border-[#D5D7DA] bg-white py-2.5 pl-9 pr-4 text-sm dark:border-slate-700 dark:bg-slate-900" /></label>
          <select value={category} onChange={event => setCategory(event.target.value)} className="rounded-xl border border-[#D5D7DA] bg-white px-4 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900"><option value="">All categories</option>{categories.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}</select>
          <input value={year} onChange={event => setYear(event.target.value.replace(/\D/g, '').slice(0, 4))} inputMode="numeric" placeholder="Year" className="rounded-xl border border-[#D5D7DA] bg-white px-4 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900" />
        </div>
        {error ? <Card className="border-red-200 bg-red-50 text-sm text-red-700">{error}</Card> : albums.length > 0 ? <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{albums.map(album => <AlbumCard key={album.id} album={album} />)}</div> : <Card className="py-16 text-center"><ImageIcon className="mx-auto h-9 w-9 text-ybc-yellow" /><h2 className="mt-4 text-xl font-bold text-ybc-black dark:text-white">No public albums found</h2><p className="mt-2 text-sm text-slate-500">Approved albums will appear here after the church office publishes them.</p></Card>}
      </div>
    </main>
  </PublicShell>;
}

function AlbumCard({ album, featured = false }: { album: Album; featured?: boolean }) {
  const image = album.cover_url?.startsWith('media:') ? mediaUrl(Number(album.cover_url.slice(6))) : album.cover_url;
  return <Link href={`/gallery/${album.slug}`} className={`group overflow-hidden rounded-2xl border border-[#D5D7DA] bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-ybc-red dark:border-slate-800 dark:bg-slate-900 ${featured ? 'md:col-span-2' : ''}`}><div className={`${featured ? 'aspect-[16/7]' : 'aspect-[4/3]'} relative bg-slate-200 dark:bg-slate-800`}>{image ? <img src={image} alt={album.title} className="h-full w-full object-cover transition duration-500 group-hover:scale-105" /> : <div className="grid h-full place-items-center text-slate-400"><ImageIcon className="h-10 w-10" /></div>}<span className="absolute bottom-3 right-3 rounded-full bg-black/75 px-3 py-1 text-xs font-bold text-white">{album.photo_count ?? 0} photos</span></div><div className="p-5"><p className="text-xs font-bold uppercase tracking-[.18em] text-ybc-red">{album.category?.name ?? 'Church life'}</p><h3 className="mt-2 text-xl font-bold text-ybc-black dark:text-white">{album.title}</h3><p className="mt-2 text-sm text-slate-500">{dateText(album.album_date)}</p></div></Link>;
}

export function PublicPhotoSearchPage() { return <PublicGalleryPage />; }

export function PublicGalleryAlbumPage({ slug }: { slug: string }) {
  const [album, setAlbum] = useState<Album | null>(null); const [photos, setPhotos] = useState<Photo[]>([]); const [selected, setSelected] = useState<Photo | null>(null); const [error, setError] = useState('');
  useEffect(() => { void apiFetch<{ data: { album: Album; photos: Photo[] } }>(`/v1/public/gallery/albums/${encodeURIComponent(slug)}`).then(response => { setAlbum(response.data.album); setPhotos(response.data.photos ?? []); }).catch(() => setError('This album is not available publicly.')); }, [slug]);
  return <PublicShell><PageBanner eyebrow={album?.category?.name ?? 'YBC GALLERY'} title={album?.title ?? (error ? 'Album not found' : 'Loading album…')} description={album?.description ?? ''} /><main className="mx-auto max-w-7xl px-5 py-14 lg:px-8">{error ? <Card className="py-12 text-center text-sm text-red-700">{error}<br /><Link href="/gallery" className="mt-4 inline-block font-bold text-ybc-red">Back to gallery</Link></Card> : <><div className="mb-8 flex items-center justify-between gap-3 text-sm text-slate-500"><span>{dateText(album?.album_date)} · {photos.length} photos</span><Link href="/gallery" className="font-bold text-ybc-red">All albums</Link></div>{photos.length ? <div className="columns-2 gap-4 space-y-4 md:columns-3 lg:columns-4">{photos.map(photo => <button key={photo.id} onClick={() => setSelected(photo)} className="group block w-full overflow-hidden rounded-xl bg-slate-200 text-left"><img src={mediaUrl(photo.media?.id)} alt={photo.alt_text ?? photo.caption ?? 'YBC gallery photo'} className="w-full transition duration-300 group-hover:scale-105" loading="lazy" /></button>)}</div> : <Card className="py-16 text-center text-sm text-slate-500">No approved public photos are available in this album.</Card>}{selected && <div className="fixed inset-0 z-[60] grid place-items-center bg-black/90 p-4" role="dialog" aria-modal="true" onClick={() => setSelected(null)}><button aria-label="Close photo" onClick={() => setSelected(null)} className="absolute right-5 top-5 text-white"><X /></button><img src={mediaUrl(selected.media?.id)} alt={selected.alt_text ?? selected.caption ?? 'YBC gallery photo'} className="max-h-[88vh] max-w-[92vw] object-contain" onClick={event => event.stopPropagation()} />{selected.caption && <p className="absolute bottom-5 max-w-xl text-center text-sm text-white">{selected.caption}</p>}</div>}</>}</main></PublicShell>;
}
