'use client';
import { useState } from 'react';
import { apiFetch } from '@/lib/api';
import { AuthCard } from '@/components/auth';
import { PublicShell } from '@/components/site';
export default function VerifyEmailPage() { const [sent, setSent] = useState(false); async function resend() { await apiFetch('/v1/auth/email/resend', { method: 'POST' }).catch(() => undefined); setSent(true); } return <PublicShell><AuthCard title="Verify your email" description="A verified email helps keep your church account secure."><div className="py-6 text-center text-sm leading-7 text-slate-500">{sent ? 'A fresh verification link has been sent.' : 'Check your inbox for a verification link. The link expires for your protection.'}<button onClick={resend} className="mt-6 block w-full rounded-xl bg-ybc-burgundy px-4 py-3 font-bold text-white">Resend verification email</button></div></AuthCard></PublicShell>; }
