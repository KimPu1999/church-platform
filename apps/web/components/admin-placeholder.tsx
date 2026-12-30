import Link from 'next/link';
import { Card } from '@/components/ui';

export default function AdminPlaceholder({ title, description }: { title: string; description: string }) {
  return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-5xl"><Link href="/admin" className="text-sm font-bold text-slate-500">← Back to administration</Link><Card className="mt-6"><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-gold">Church administration</p><h1 className="mt-2 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{title}</h1><p className="mt-3 text-sm leading-6 text-slate-500">{description}</p></Card></div></main>;
}
