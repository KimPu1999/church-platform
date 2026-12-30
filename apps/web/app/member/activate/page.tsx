'use client';

import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { FormEvent, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { AuthCard, Field } from '@/components/auth';
import { PublicShell } from '@/components/site';

export default function Page() {
  const search = useSearchParams();
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setError(''); setSuccess('');
    const form = new FormData(event.currentTarget);
    try { await apiFetch('/v1/member-access/activate', { method: 'POST', body: JSON.stringify({ token: form.get('token'), password: form.get('password'), password_confirmation: form.get('password_confirmation') }) }); setSuccess('Portal access activated. You can now sign in.'); }
    catch (e) { setError(e instanceof Error ? e.message : 'Unable to activate portal access.'); }
  }
  return <PublicShell><AuthCard title="Activate member portal" description="Set your own secure password from the invitation sent by the church office."><form onSubmit={submit} className="mt-8 space-y-5"><Field label="Invitation token" name="token" defaultValue={search?.get('token') ?? ''} required /><Field label="Password" name="password" type="password" required /><Field label="Confirm password" name="password_confirmation" type="password" required />{error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}{success && <p className="rounded-xl bg-green-50 p-3 text-sm text-green-700">{success} <Link className="font-bold" href="/member/login">Sign in</Link></p>}<button className="w-full rounded-xl bg-ybc-burgundy px-4 py-3 text-sm font-bold text-white">Activate access</button></form></AuthCard></PublicShell>;
}
