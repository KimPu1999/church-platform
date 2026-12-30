'use client';
import Link from 'next/link';
import { useEffect, useState } from 'react';
import { ArrowLeft, CheckCircle2 } from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';
import { Field } from '@/components/auth';
export default function CreateFamilyPage() {
  const [done, setDone] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [registeredAt, setRegisteredAt] = useState('');

  useEffect(() => setRegisteredAt(new Date().toISOString().slice(0, 10)), []);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    try {
      const data = Object.fromEntries(new FormData(event.currentTarget).entries());
      const result = await apiFetch<{ data: { id: number } }>('/v1/admin/families', { method: 'POST', body: JSON.stringify(data) });
      setDone(`/admin/families/${result.data.id}`);
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Unable to create family.');
    } finally {
      setBusy(false);
    }
  }

  if (done) return <main className="min-h-screen bg-[#f5f6f8] px-5 py-16 dark:bg-slate-950"><Card className="mx-auto max-w-xl py-12 text-center"><CheckCircle2 className="mx-auto h-12 w-12 text-emerald-600" /><h1 className="mt-5 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">Family created</h1><p className="mt-3 text-slate-500">The permanent family ID has been generated and the household is ready for member assignment.</p><Link href={done} className="mt-7 inline-block rounded-xl bg-ybc-burgundy px-5 py-3 text-sm font-bold text-white">Open family profile</Link></Card></main>;

  return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-4xl"><Link href="/admin/families" className="text-sm font-semibold text-slate-500"><ArrowLeft className="mr-2 inline h-4 w-4" />Back to families</Link><h1 className="mt-5 font-serif text-3xl font-bold text-ybc-burgundy dark:text-white">Add church family</h1><p className="mt-2 text-sm text-slate-500">Family ID is generated safely and remains stable across years.</p><form onSubmit={submit} className="mt-7 space-y-6"><Card><h2 className="text-lg font-bold text-ybc-burgundy dark:text-white">Family information</h2><div className="mt-5 grid gap-5 sm:grid-cols-2"><Field label="Family name" name="name" required /><Field label="Myanmar family name" name="myanmar_name" /><Field label="Household display name" name="display_name" /><Field label="Registration date" name="registered_at" type="date" required value={registeredAt} onChange={event => setRegisteredAt(event.target.value)} /><Field label="Township" name="township" /><Field label="State or region" name="state_or_region" /><Field label="Country" name="country" defaultValue="Myanmar" /><Field label="Household phone" name="household_phone" /></div><label className="mt-5 block text-sm font-semibold text-ybc-burgundy dark:text-white">Household address<textarea name="address_line" rows={2} className="mt-2 w-full rounded-xl border border-[#e7e1d5] bg-white px-4 py-3 font-normal dark:border-slate-700 dark:bg-slate-800" /></label></Card><Card><h2 className="text-lg font-bold text-ybc-burgundy dark:text-white">Head and household setup</h2><p className="mt-2 text-sm text-slate-500">Create the family first, then assign existing church members from the family profile. Headship is not inferred from gender.</p></Card>{error && <p className="rounded-xl bg-red-50 p-4 text-sm text-red-700">{error}</p>}<div className="flex justify-end gap-3"><Link href="/admin/families" className="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold dark:border-slate-800 dark:bg-slate-900">Cancel</Link><button disabled={busy} className="rounded-xl bg-ybc-burgundy px-5 py-3 text-sm font-bold text-white disabled:opacity-60">{busy ? 'Saving…' : 'Save family'}</button></div></form></div></main>;
}
