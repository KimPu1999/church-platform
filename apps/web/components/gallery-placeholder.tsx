import Link from 'next/link';
import { Card } from '@/components/ui';

export function GalleryPlaceholder({ title, description = 'This gallery surface is ready for the next implementation phase.' }: { title: string; description?: string }) {
  return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-5xl"><Link href="/admin/gallery" className="text-sm font-bold text-slate-500">← Back to gallery</Link><Card className="mt-6"><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church gallery</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{title}</h1><p className="mt-3 text-sm text-slate-500">{description}</p></Card></div></main>;
}
