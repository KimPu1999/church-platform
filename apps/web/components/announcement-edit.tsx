'use client';

import Link from 'next/link';
import { ArrowLeft, LoaderCircle, Save, ShieldAlert } from 'lucide-react';
import { useParams, useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/api';

type AnnouncementForm = {
  title: string;
  myanmar_title: string;
  body: string;
  myanmar_body: string;
  excerpt: string;
};

export default function AnnouncementEdit() {
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const [form, setForm] = useState<AnnouncementForm>({ title: '', myanmar_title: '', body: '', myanmar_body: '', excerpt: '' });
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    if (!params.id) return;
    void apiFetch<{ data: AnnouncementForm }>(`/v1/admin/announcements/${params.id}`)
      .then((response) => setForm({ title: response.data.title ?? '', myanmar_title: response.data.myanmar_title ?? '', body: response.data.body ?? '', myanmar_body: response.data.myanmar_body ?? '', excerpt: response.data.excerpt ?? '' }))
      .catch((reason: unknown) => setError(reason instanceof Error ? reason.message : 'Unable to load this announcement.'))
      .finally(() => setLoading(false));
  }, [params.id]);

  function update(name: keyof AnnouncementForm, value: string) {
    setForm((current) => ({ ...current, [name]: value }));
  }

  async function submit(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true); setError(''); setMessage('');
    try {
      await apiFetch(`/v1/admin/announcements/${params.id}`, { method: 'PATCH', body: JSON.stringify(form) });
      setMessage('Announcement updated successfully.');
      window.dispatchEvent(new CustomEvent('ybc:announcement-updated'));
    } catch (reason: unknown) {
      setError(reason instanceof Error ? reason.message : 'Unable to update this announcement.');
    } finally { setSaving(false); }
  }

  return <main className="min-h-screen bg-[#F1F2F3] px-4 py-7 text-ybc-black dark:bg-ybc-black dark:text-white sm:px-6 lg:px-8"><div className="mx-auto max-w-4xl"><Link href="/admin/dashboard" className="inline-flex items-center gap-2 text-sm font-semibold text-ybc-muted hover:text-ybc-red"><ArrowLeft className="h-4 w-4" />Back to dashboard</Link><div className="mt-5 rounded-xl border border-[#D5D7DA] bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-8"><div className="flex items-start justify-between gap-4"><div><p className="text-xs font-bold uppercase tracking-[.2em] text-ybc-red">YBC Announcements</p><h1 className="mt-2 text-3xl font-extrabold text-ybc-black dark:text-white">Edit announcement</h1><p className="mt-2 text-sm text-ybc-muted">Changes are validated and versioned by Laravel.</p></div><Save className="h-7 w-7 text-ybc-red" /></div>{error && <div className="mt-6 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"><ShieldAlert className="h-4 w-4" />{error}</div>}{loading ? <div className="mt-8 flex items-center gap-2 text-sm text-ybc-muted"><LoaderCircle className="h-4 w-4 animate-spin" />Loading announcement...</div> : <form onSubmit={submit} className="mt-8 space-y-5"><TextField label="Title" value={form.title} onChange={(value) => update('title', value)} required /><TextField label="Myanmar title" value={form.myanmar_title} onChange={(value) => update('myanmar_title', value)} /><TextField label="Excerpt" value={form.excerpt} onChange={(value) => update('excerpt', value)} /><TextArea label="English content" value={form.body} onChange={(value) => update('body', value)} required /><TextArea label="Myanmar content" value={form.myanmar_body} onChange={(value) => update('myanmar_body', value)} /><div className="flex flex-wrap items-center gap-3"><button disabled={saving} className="rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white hover:bg-ybc-red-hover disabled:opacity-60">{saving ? <LoaderCircle className="mr-2 inline h-4 w-4 animate-spin" /> : <Save className="mr-2 inline h-4 w-4" />}Save changes</button><Link href="/admin/dashboard" className="rounded-lg border border-[#D5D7DA] px-5 py-3 text-sm font-bold text-ybc-black hover:bg-[#F1F2F3] dark:border-slate-700 dark:text-white dark:hover:bg-slate-800">Cancel</Link>{message && <span className="text-sm font-semibold text-green-700">{message}</span>}</div></form>}</div></div></main>;
}

function TextField({ label, value, onChange, required = false }: { label: string; value: string; onChange: (value: string) => void; required?: boolean }) { return <label className="block text-sm font-bold text-ybc-black dark:text-white">{label}<input required={required} value={value} onChange={(event) => onChange(event.target.value)} className="mt-2 w-full rounded-lg border border-[#D5D7DA] bg-white px-3 py-3 font-normal outline-none focus:border-ybc-red dark:border-slate-700 dark:bg-slate-800 dark:text-white" /></label>; }
function TextArea({ label, value, onChange, required = false }: { label: string; value: string; onChange: (value: string) => void; required?: boolean }) { return <label className="block text-sm font-bold text-ybc-black dark:text-white">{label}<textarea required={required} rows={8} value={value} onChange={(event) => onChange(event.target.value)} className="mt-2 w-full rounded-lg border border-[#D5D7DA] bg-white px-3 py-3 font-normal outline-none focus:border-ybc-red dark:border-slate-700 dark:bg-slate-800 dark:text-white" /></label>; }
