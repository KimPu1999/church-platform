'use client';

import Link from 'next/link';
import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import { apiFetch } from '@/lib/api';
import { AuthCard, Field, useAuth } from '@/components/auth';
import { PublicShell } from '@/components/site';

const adminRoles = ['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer'];

export default function LoginPage() {
  const [show, setShow] = useState(false);
  const [busy, setBusy] = useState(false);
  const [mfa, setMfa] = useState(false);
  const [challengeToken, setChallengeToken] = useState('');
  const [error, setError] = useState('');
  const { refresh } = useAuth();

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setError('');
    const form = new FormData(event.currentTarget);

    try {
      const result = await apiFetch<{ redirect?: string; mfa_required?: boolean; challenge?: string }>('/v1/auth/login', {
        method: 'POST',
        body: JSON.stringify({ email: form.get('email'), password: form.get('password'), remember: form.get('remember') === 'on' }),
      });
      if (result.mfa_required) {
        setChallengeToken(result.challenge ?? '');
        setMfa(true);
      } else {
        await refresh();
        window.location.assign(result.redirect ?? '/member/dashboard');
      }
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Unable to sign in.');
    } finally {
      setBusy(false);
    }
  }

  async function challenge(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      await apiFetch('/v1/auth/mfa/challenge', {
        method: 'POST',
        body: JSON.stringify({ challenge: challengeToken, code: new FormData(event.currentTarget).get('code') }),
      });
      const result = await apiFetch<{ user: { auth_role?: string } }>('/v1/auth/me');
      await refresh();
      const role = result.user.auth_role ?? '';
      window.location.assign(adminRoles.includes(role) ? '/admin/dashboard' : role === 'fellowship_leader' ? '/fellowship/dashboard' : '/member/dashboard');
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Invalid authenticator code.');
    } finally {
      setBusy(false);
    }
  }

  return <PublicShell><AuthCard title={mfa ? 'Verify your sign in' : 'Member login'} description={mfa ? 'Enter the six-digit code from your authenticator app.' : 'Sign in to your secure church workspace.'}>
    {mfa ? <form onSubmit={challenge} className="mt-8 space-y-5"><Field label="Authenticator or recovery code" name="code" inputMode="numeric" required autoComplete="one-time-code" />{error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}<button disabled={busy} className="w-full rounded-xl bg-ybc-burgundy px-4 py-3 text-sm font-bold text-white disabled:opacity-60">{busy ? 'Verifying…' : 'Verify and continue'}</button></form> : <form onSubmit={submit} className="mt-8 space-y-5"><Field label="Email or Member ID" name="email" required autoComplete="username" /><label className="block text-sm font-semibold text-ybc-burgundy dark:text-white">Password<div className="relative mt-2"><input required name="password" type={show ? 'text' : 'password'} autoComplete="current-password" className="w-full rounded-xl border border-[#e7e1d5] bg-white px-4 py-3 pr-11 font-normal outline-none focus:border-ybc-gold focus:ring-2 focus:ring-ybc-gold/20 dark:border-slate-700 dark:bg-slate-800" /><button type="button" aria-label={show ? 'Hide password' : 'Show password'} onClick={() => setShow(!show)} className="absolute right-3 top-3 text-slate-400">{show ? <EyeOff className="h-5 w-5" /> : <Eye className="h-5 w-5" />}</button></div></label>{error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}<div className="flex items-center justify-between text-xs"><label className="text-slate-500"><input name="remember" type="checkbox" className="mr-2 accent-gold" />Remember me</label><Link href="/forgot-password" className="font-semibold text-ybc-gold">Forgot password?</Link></div><button disabled={busy} className="w-full rounded-xl bg-ybc-burgundy px-4 py-3 text-sm font-bold text-white disabled:opacity-60">{busy ? 'Signing in…' : 'Sign in'}</button><p className="text-center text-sm text-slate-500">New here? <Link href="/register" className="font-bold text-ybc-gold">Create an account</Link></p></form>}
  </AuthCard></PublicShell>;
}
