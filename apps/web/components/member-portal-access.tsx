'use client';

import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';

type PortalStatus = { user?: { id: number; name: string; email: string; account_status: string; email_verified_at?: string | null; auth_role?: string } | null; link?: { status: string } | null; invitation?: { status: string; expires_at: string } | null };

export default function MemberPortalAccess({ memberId }: { memberId: string }) {
  const [status, setStatus] = useState<PortalStatus | null>(null);
  const [email, setEmail] = useState('');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  async function load() {
    try { setStatus((await apiFetch<{ data: PortalStatus }>(`/v1/admin/members/${memberId}/portal`)).data); } catch (error) { setMessage(error instanceof Error ? error.message : 'Unable to load portal access.'); }
  }
  useEffect(() => { void load(); }, [memberId]);

  async function action(path: string, body?: Record<string, unknown>) {
    setBusy(true); setMessage('');
    try { const result = await apiFetch<{ message?: string; data?: { activation_url?: string } }>(`/v1/admin/members/${memberId}/portal/${path}`, { method: 'POST', body: JSON.stringify(body ?? {}) }); setMessage(result.data?.activation_url ? `${result.message ?? 'Invitation created.'} Activation link: ${result.data.activation_url}` : result.message ?? 'Portal access updated.'); await load(); } catch (error) { setMessage(error instanceof Error ? error.message : 'Unable to update portal access.'); } finally { setBusy(false); }
  }

  return <Card className="mt-6"><h2 className="text-xl font-bold text-ybc-burgundy dark:text-white">Member portal access</h2><p className="mt-2 text-sm text-slate-500">Link only a verified existing account or create a one-time invitation. Accounts are never matched by name.</p>{status?.user && <div className="mt-4 rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800"><p className="font-semibold text-ybc-burgundy dark:text-white">{status.user.email}</p><p className="mt-1 text-slate-500">Account: {status.user.account_status} · Link: {status.link?.status ?? 'legacy/direct'}</p><p className="mt-1 text-slate-500">Email verified: {status.user.email_verified_at ? 'Yes' : 'No'}</p></div>}<div className="mt-5 flex flex-col gap-3 sm:flex-row"><input value={email} onChange={(event) => setEmail(event.target.value)} type="email" placeholder="Verified account email" className="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-900" /><button disabled={busy || !email} onClick={() => void action('link', { email })} className="rounded-xl bg-ybc-burgundy px-4 py-3 text-sm font-bold text-white disabled:opacity-50">Link existing</button><button disabled={busy || !email} onClick={() => void action('invite', { email })} className="rounded-xl border border-ybc-burgundy px-4 py-3 text-sm font-bold text-ybc-burgundy disabled:opacity-50 dark:text-white">Invite</button></div>{status?.user && <div className="mt-4 flex flex-wrap gap-2"><button disabled={busy} onClick={() => void action(status.link?.status === 'suspended' ? 'restore' : 'suspend')} className="rounded-xl border px-4 py-2 text-sm font-bold">{status.link?.status === 'suspended' ? 'Restore access' : 'Suspend access'}</button><button disabled={busy} onClick={() => void action('unlink')} className="rounded-xl border border-red-200 px-4 py-2 text-sm font-bold text-red-600">Unlink and revoke sessions</button></div>}{message && <p className="mt-4 break-words rounded-xl bg-ybc-gold/10 p-3 text-sm text-ybc-burgundy dark:text-slate-200">{message}</p>}</Card>;
}
