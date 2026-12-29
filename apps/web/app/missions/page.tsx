import Link from 'next/link';
import { PublicShell } from '@/components/site';
export const metadata = { title: 'Missions | Grace Community Church' };
export default function Page() { return <PublicShell><main className="mx-auto max-w-7xl px-5 py-16 lg:px-8"><p className="text-xs font-bold uppercase tracking-[.22em] text-gold">Serve beyond our walls</p><h1 className="mt-3 font-serif text-4xl font-bold text-navy dark:text-white">Missions & outreach</h1><p className="mt-4 max-w-2xl text-slate-500">Discover approved mission projects, community outreach and practical ways to serve with Grace Community.</p><Link href="/missions/projects" className="mt-7 inline-block rounded-xl bg-navy px-5 py-3 text-sm font-bold text-white">Explore projects</Link></main></PublicShell>; }
