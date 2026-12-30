'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { ArrowRight, BriefcaseBusiness, Church, ShieldCheck, UsersRound } from 'lucide-react';
import { AuthGuard } from '@/components/auth';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type Workspace = { key: string; name: string; description: string; href: string };

export default function WorkspacesPage() { return <AuthGuard><WorkspaceSelector /></AuthGuard>; }

function WorkspaceSelector() {
  const [items, setItems] = useState<Workspace[]>([]); const [error, setError] = useState('');
  useEffect(() => { void apiFetch<{ data: Workspace[] }>('/v1/auth/workspaces').then((result) => setItems(result.data)).catch((reason) => setError(reason instanceof Error ? reason.message : 'Unable to load authorized workspaces.')); }, []);
  const icons = { admin: ShieldCheck, security: ShieldCheck, member: Church, fellowship: UsersRound, pastor: UsersRound, finance: BriefcaseBusiness, hr: BriefcaseBusiness } as Record<string, typeof Church>;
  return <main className="min-h-screen bg-[#F5F7FB] px-5 py-12 dark:bg-[#0B1220]"><div className="mx-auto max-w-5xl"><p className="text-xs font-bold uppercase tracking-[.24em] text-ybc-red">Yangon Baptist Church</p><h1 className="mt-3 font-serif text-4xl font-bold text-ybc-black dark:text-white">Choose a workspace</h1><p className="mt-3 max-w-2xl text-sm leading-7 text-slate-500 dark:text-slate-300">Only workspaces authorized for your account are shown. Access is checked again by the backend when you open a workspace.</p>{error && <p role="alert" className="mt-6 rounded-xl bg-red-50 p-4 text-sm text-red-700">{error}</p>}<div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{items.map((workspace) => { const Icon = icons[workspace.key] ?? BriefcaseBusiness; return <Link key={workspace.key} href={workspace.href}><Card className="h-full transition hover:-translate-y-0.5 hover:border-ybc-red"><span className="grid h-12 w-12 place-items-center rounded-xl bg-ybc-yellow text-ybc-black"><Icon /></span><h2 className="mt-5 text-xl font-bold text-ybc-black dark:text-white">{workspace.name}</h2><p className="mt-3 text-sm leading-7 text-slate-500 dark:text-slate-300">{workspace.description}</p><span className="mt-5 inline-flex items-center text-sm font-bold text-ybc-red">Open workspace <ArrowRight className="ml-2 h-4 w-4" /></span></Card></Link>; })}{!error && !items.length && <Card className="sm:col-span-2 lg:col-span-3 py-12 text-center text-sm text-slate-500">No authorized workspaces are available.</Card>}</div></div></main>;
}
