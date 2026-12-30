import Link from 'next/link';
import { PublicShell } from '@/components/site';
export default function UnauthorizedPage() { return <PublicShell><main className="grid min-h-[60vh] place-items-center px-5 py-16 text-center"><div><p className="text-sm font-bold uppercase tracking-[.25em] text-ybc-gold">401</p><h1 className="mt-4 font-serif text-4xl font-bold text-ybc-burgundy dark:text-white">Please sign in first.</h1><Link href="/login" className="mt-7 inline-block rounded-xl bg-ybc-burgundy px-5 py-3 text-sm font-bold text-white">Go to login</Link></div></main></PublicShell>; }
