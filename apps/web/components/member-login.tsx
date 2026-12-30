'use client';

import Link from 'next/link';
import { Eye, EyeOff, LockKeyhole, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { apiFetch } from '@/lib/api';
import { BrandMark, assetUrl, useBranding } from '@/components/branding';
import { useAuth } from '@/components/auth';

const adminRoles = ['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer'];

export function MemberLogin() {
  const { branding } = useBranding();
  const { refresh } = useAuth();
  const [show, setShow] = useState(false);
  const [busy, setBusy] = useState(false);
  const [mfa, setMfa] = useState(false);
  const [challenge, setChallenge] = useState('');
  const [error, setError] = useState('');
  const background = assetUrl(branding.login_background_url);

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError('');
    const form = new FormData(event.currentTarget);
    try {
      const result = await apiFetch<{ redirect?: string; mfa_required?: boolean; challenge?: string }>('/v1/auth/login', { method: 'POST', body: JSON.stringify({ email: form.get('email'), password: form.get('password'), remember: form.get('remember') === 'on' }) });
      if (result.mfa_required) { setChallenge(result.challenge ?? ''); setMfa(true); } else { await refresh(); window.location.assign(result.redirect ?? '/member/dashboard'); }
    } catch (reason: unknown) { setError(reason instanceof Error ? reason.message : 'Unable to sign in.'); }
    finally { setBusy(false); }
  }

  async function verify(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError('');
    try {
      await apiFetch('/v1/auth/mfa/challenge', { method: 'POST', body: JSON.stringify({ challenge, code: new FormData(event.currentTarget).get('code') }) });
      const result = await apiFetch<{ user: { auth_role?: string } }>('/v1/auth/me'); await refresh();
      const role = result.user.auth_role ?? '';
      window.location.assign(adminRoles.includes(role) ? '/admin/dashboard' : role === 'fellowship_leader' ? '/fellowship/dashboard' : '/member/dashboard');
    } catch (reason: unknown) { setError(reason instanceof Error ? reason.message : 'Invalid authenticator code.'); }
    finally { setBusy(false); }
  }

  return <main className="grid min-h-screen bg-white lg:grid-cols-[1.05fr_.95fr] dark:bg-[#0B1220]">
    <section className="relative hidden min-h-screen overflow-hidden bg-[#101827] lg:block" style={background ? { backgroundImage: `linear-gradient(rgb(16 24 39 / .82), rgb(53 13 32 / .92)), url(${background})`, backgroundSize: 'cover', backgroundPosition: 'center' } : undefined}><div className="absolute inset-0 bg-gradient-to-br from-[#101827] via-transparent to-[#350D20]" /><div className="relative flex min-h-screen flex-col justify-between p-12 text-white xl:p-20"><Link href="/" className="w-fit"><BrandMark variant="full" size="header" /></Link><div className="max-w-xl"><span className="inline-flex rounded-full bg-ybc-yellow px-3 py-1.5 text-xs font-bold text-ybc-black">YBC Member Portal</span><h1 className="mt-6 text-5xl font-extrabold leading-tight">Stay connected to your church family.</h1><p className="mt-5 max-w-lg text-base leading-8 text-white/75">Access your membership, fellowship, events, learning and church resources in one secure place.</p><div className="mt-8 grid gap-3 text-sm text-white/80"><p><ShieldCheck className="mr-2 inline h-5 w-5 text-ybc-yellow" />Secure member-only access</p><p><LockKeyhole className="mr-2 inline h-5 w-5 text-ybc-yellow" />Your private records stay protected</p></div></div><p className="text-sm text-white/55">Yangon Baptist Church · YBC Church Platform</p></div></section>
    <section className="flex min-h-screen items-center justify-center px-5 py-12 sm:px-10"><div className="w-full max-w-md"><div className="lg:hidden"><Link href="/" className="flex justify-center"><BrandMark variant="compact" size="large" /></Link><p className="mt-4 text-center text-xs font-bold uppercase tracking-[.2em] text-ybc-red">YBC Member Portal</p></div><div className="mt-8 rounded-2xl border border-slate-200 bg-white p-7 shadow-xl dark:border-white/10 dark:bg-[#141F30] sm:p-9 lg:mt-0"><h2 className="text-3xl font-extrabold text-ybc-black dark:text-white">{mfa ? 'Verify your sign in' : 'Welcome back'}</h2><p className="mt-2 text-sm leading-6 text-ybc-muted dark:text-slate-300">{mfa ? 'Enter the six-digit code from your authenticator app.' : `Sign in to your ${branding.member_name}.`}</p>{mfa ? <form onSubmit={verify} className="mt-8 space-y-5"><label className="block text-sm font-semibold text-ybc-black dark:text-white">Authenticator or recovery code<input name="code" required inputMode="numeric" autoComplete="one-time-code" className="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 outline-none focus:border-ybc-red dark:border-white/10 dark:bg-[#0B1220] dark:text-white" /></label>{error && <ErrorMessage error={error} />}<button disabled={busy} className="w-full rounded-xl bg-ybc-red px-4 py-3 font-bold text-white disabled:opacity-60">{busy ? 'Verifying…' : 'Verify and continue'}</button></form> : <form onSubmit={submit} className="mt-8 space-y-5"><label className="block text-sm font-semibold text-ybc-black dark:text-white">Email or Member ID<input name="email" required autoComplete="username" className="mt-2 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 outline-none focus:border-ybc-red dark:border-white/10 dark:bg-[#0B1220] dark:text-white" /></label><label className="block text-sm font-semibold text-ybc-black dark:text-white">Password<div className="relative mt-2"><input name="password" required type={show ? 'text' : 'password'} autoComplete="current-password" className="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-11 outline-none focus:border-ybc-red dark:border-white/10 dark:bg-[#0B1220] dark:text-white" /><button type="button" aria-label={show ? 'Hide password' : 'Show password'} onClick={() => setShow((value) => !value)} className="absolute right-3 top-3 text-ybc-muted">{show ? <EyeOff className="h-5 w-5" /> : <Eye className="h-5 w-5" />}</button></div></label>{error && <ErrorMessage error={error} />}<div className="flex items-center justify-between text-xs"><label className="text-ybc-muted"><input name="remember" type="checkbox" className="mr-2 accent-ybc-red" />Remember me</label><Link href="/member/forgot-password" className="font-bold text-ybc-red">Forgot password?</Link></div><button disabled={busy} className="w-full rounded-xl bg-ybc-red px-4 py-3 font-bold text-white transition hover:bg-ybc-red-hover disabled:opacity-60">{busy ? 'Signing in…' : 'Sign in'}</button><p className="text-center text-sm text-ybc-muted">Need an account? <Link href="/register" className="font-bold text-ybc-red">Create an account</Link></p></form>}</div></div></section>
  </main>;
}

function ErrorMessage({ error }: { error: string }) { return <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/30 dark:text-red-200">{error}</p>; }
