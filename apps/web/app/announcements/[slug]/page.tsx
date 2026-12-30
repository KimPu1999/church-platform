import Link from 'next/link';
import { notFound } from 'next/navigation';
import { announcements } from '@/lib/site-data';
import { PageBanner, PublicShell } from '@/components/site';
export function generateStaticParams() { return announcements.map(item => ({ slug: item.slug })); }
export default async function AnnouncementDetail({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; const item = announcements.find(entry => entry.slug === slug); if (!item) notFound(); return <PublicShell><PageBanner eyebrow={item.category} title={item.title} description={item.excerpt} /><main className="mx-auto max-w-4xl px-5 py-14 lg:px-8"><p className="text-sm text-slate-400">Published {new Date(`${item.date}T00:00:00Z`).toLocaleDateString('en-US', { dateStyle: 'long', timeZone: 'UTC' })}</p><img src={item.image} alt="" className="mt-8 h-[360px] w-full rounded-3xl object-cover" /><p className="mt-9 text-lg leading-9 text-slate-600 dark:text-slate-300">{item.body}</p><Link href="/announcements" className="mt-10 inline-block text-sm font-bold text-ybc-gold">← Back to announcements</Link></main></PublicShell>; }
