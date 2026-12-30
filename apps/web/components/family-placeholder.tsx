'use client';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { ArrowLeft, Construction } from 'lucide-react';
import { Card } from '@/components/ui';
export default function FamilyPlaceholder({ title, description }: { title: string; description: string }) { const { id } = useParams<{ id: string }>(); return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-4xl"><Link href={`/admin/families/${id}`} className="text-sm font-semibold text-slate-500"><ArrowLeft className="mr-2 inline h-4 w-4" />Back to family</Link><Card className="mt-7 py-14 text-center"><Construction className="mx-auto h-10 w-10 text-ybc-gold" /><h1 className="mt-5 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">{title}</h1><p className="mx-auto mt-3 max-w-lg text-sm leading-7 text-slate-500">{description}</p><p className="mt-6 text-xs font-semibold uppercase tracking-wider text-ybc-gold">Phase 06 integration surface</p></Card></div></main>; }
