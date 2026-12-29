'use client';
import { useEffect } from 'react';
export default function Error({ reset }: { error: Error & { digest?: string }; reset: () => void }) { useEffect(() => {}, []); return <main className="grid min-h-screen place-items-center bg-ivory px-5 text-center"><div><p className="text-sm font-bold uppercase tracking-[.25em] text-gold">Something went wrong</p><h1 className="mt-4 font-serif text-3xl font-bold text-navy">Please try again.</h1><button onClick={() => reset()} className="mt-7 rounded-xl bg-navy px-5 py-3 text-sm font-bold text-white">Retry</button></div></main>; }
