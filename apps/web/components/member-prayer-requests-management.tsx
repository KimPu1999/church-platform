'use client';

import { useEffect, useMemo, useState, type FormEvent, type ReactNode } from 'react';
import { CalendarDays, Eye, Pencil, Plus, X } from 'lucide-react';
import { apiFetch, ApiError } from '@/lib/api';
import { DataTable, type DataTableColumn } from '@/components/data-table';
import { MemberPageHeader } from '@/components/member-portal-ui';

type PrayerRequest = {
  id: number;
  request_number?: string | null;
  title?: string | null;
  category_id?: number | null;
  category?: string | null;
  privacy_preference?: string | null;
  status: string;
  created_at: string;
  updated_at: string;
};

type Category = { id: number; name: string; myanmar_name?: string | null };
type PrayerDetails = PrayerRequest & { request?: string | null; contact_permission?: boolean; keep_private?: boolean };
type PrayerForm = { title: string; category_id: string; request: string; privacy_preference: string; contact_permission: boolean };
type SortState = { key: string; direction: 'asc' | 'desc' };

const initialForm: PrayerForm = { title: '', category_id: '', request: '', privacy_preference: 'pastor_only', contact_permission: false };
const editableStatuses = new Set(['draft', 'submitted']);
const withdrawableStatuses = new Set(['draft', 'submitted', 'under_review']);

function unpack<T>(response: any) {
  const payload = response?.data ?? response;
  return {
    rows: (Array.isArray(payload?.data) ? payload.data : []) as T[],
    page: Number(payload?.current_page ?? 1),
    lastPage: Number(payload?.last_page ?? 1),
    total: Number(payload?.total ?? 0),
  };
}

function formatDate(value?: string | null) { return value ? new Date(value).toLocaleDateString() : '—'; }
function readable(value?: string | null) { return String(value ?? '—').replaceAll('_', ' '); }
function statusBadge(status: string) {
  const tone = ['resolved', 'completed'].includes(status) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : ['withdrawn', 'archived'].includes(status) ? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300';
  return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-bold capitalize ${tone}`}>{readable(status)}</span>;
}

function Dialog({ title, children, onClose }: { title: string; children: ReactNode; onClose: () => void }) {
  return <div className="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 p-0 sm:items-center sm:p-4" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
    <section role="dialog" aria-modal="true" aria-labelledby="prayer-dialog-title" className="max-h-[92dvh] w-full overflow-y-auto rounded-t-3xl border border-[var(--site-border)] bg-[var(--site-surface)] p-5 text-[var(--site-text)] shadow-2xl sm:max-w-2xl sm:rounded-3xl sm:p-7">
      <div className="flex items-start justify-between gap-4"><h2 id="prayer-dialog-title" className="font-serif text-2xl font-bold">{title}</h2><button type="button" onClick={onClose} aria-label="Close dialog" className="rounded-xl p-2 text-[var(--site-muted)] hover:bg-[var(--site-hover)]"><X className="h-5 w-5" /></button></div>{children}
    </section>
  </div>;
}

function PrayerFormDialog({ form, setForm, categories, editing, saving, error, onSubmit, onClose }: { form: PrayerForm; setForm: (form: PrayerForm) => void; categories: Category[]; editing: boolean; saving: boolean; error: string; onSubmit: (event: FormEvent<HTMLFormElement>) => void; onClose: () => void }) {
  const input = 'mt-2 w-full rounded-xl border border-[var(--site-border)] bg-[var(--site-surface)] px-3.5 py-3 text-sm text-[var(--site-text)] outline-none transition placeholder:text-[var(--site-muted)] focus-visible:ring-2 focus-visible:ring-[var(--site-focus)]';
  return <Dialog title={editing ? 'Edit Prayer Request' : 'New Prayer Request'} onClose={onClose}>
    <p className="mt-2 text-sm leading-6 text-[var(--site-muted)]">Your request is private by default. It will only be shared according to the privacy option you choose.</p>
    <form onSubmit={onSubmit} className="mt-6 grid gap-4">
      <label className="text-sm font-semibold">Title<input required maxLength={180} value={form.title} onChange={(event) => setForm({ ...form, title: event.target.value })} className={input} placeholder="A short title for your request" /></label>
      <label className="text-sm font-semibold">Prayer Category<select value={form.category_id} onChange={(event) => setForm({ ...form, category_id: event.target.value })} className={input}><option value="">Select a category</option>{categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}</select></label>
      <label className="text-sm font-semibold">Prayer Request<textarea required minLength={2} maxLength={10000} rows={7} value={form.request} onChange={(event) => setForm({ ...form, request: event.target.value })} className={input} placeholder="Share what you would like the church to pray for." /></label>
      <label className="text-sm font-semibold">Privacy<select value={form.privacy_preference} onChange={(event) => setForm({ ...form, privacy_preference: event.target.value })} className={input}><option value="pastor_only">Assigned pastor only</option><option value="assigned_team">Assigned prayer team</option><option value="anonymous">Anonymous team sharing</option></select></label>
      <label className="flex items-start gap-3 rounded-xl border border-[var(--site-border)] bg-[var(--site-surface-muted)] p-3 text-sm text-[var(--site-muted)]"><input type="checkbox" checked={form.contact_permission} onChange={(event) => setForm({ ...form, contact_permission: event.target.checked })} className="mt-0.5 h-4 w-4 accent-[var(--site-primary)]" /> <span>Allow follow-up contact from an authorized church care worker.</span></label>
      {error && <p role="alert" className="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-200">{error}</p>}
      <div className="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"><button type="button" onClick={onClose} className="rounded-xl border border-[var(--site-border)] px-4 py-3 text-sm font-bold text-[var(--site-text)] hover:bg-[var(--site-hover)]">Cancel</button><button type="submit" disabled={saving} className="rounded-xl bg-[var(--site-primary)] px-4 py-3 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-60">{saving ? 'Saving…' : editing ? 'Save Changes' : 'Submit Privately'}</button></div>
    </form>
  </Dialog>;
}

export function MemberPrayerRequestsManagement() {
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const [categoryId, setCategoryId] = useState('');
  const [status, setStatus] = useState('');
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [sort, setSort] = useState<SortState>({ key: 'created_at', direction: 'desc' });
  const [reload, setReload] = useState(0);
  const [rows, setRows] = useState<PrayerRequest[]>([]);
  const [pagination, setPagination] = useState({ page: 1, lastPage: 1, total: 0 });
  const [categories, setCategories] = useState<Category[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [dialog, setDialog] = useState<'new' | 'edit' | 'view' | null>(null);
  const [selected, setSelected] = useState<PrayerRequest | null>(null);
  const [details, setDetails] = useState<PrayerDetails | null>(null);
  const [detailsLoading, setDetailsLoading] = useState(false);
  const [form, setForm] = useState<PrayerForm>(initialForm);
  const [formError, setFormError] = useState('');
  const [saving, setSaving] = useState(false);
  const [withdrawingId, setWithdrawingId] = useState<number | null>(null);

  const url = useMemo(() => {
    const query = new URLSearchParams({ page: String(page), per_page: '15', sort: sort.key, direction: sort.direction });
    if (search.trim()) query.set('search', search.trim());
    if (categoryId) query.set('category_id', categoryId);
    if (status) query.set('status', status);
    if (dateFrom) query.set('date_from', dateFrom);
    if (dateTo) query.set('date_to', dateTo);
    return `/v1/member/prayer-requests?${query}`;
  }, [page, search, categoryId, status, dateFrom, dateTo, sort]);

  useEffect(() => { let active = true; setLoading(true); setError(''); void apiFetch<any>(url).then((response) => { if (!active) return; const result = unpack<PrayerRequest>(response); setRows(result.rows); setPagination({ page: result.page, lastPage: result.lastPage, total: result.total }); }).catch((reason: unknown) => { if (active) setError(reason instanceof Error ? reason.message : 'Unable to load your prayer requests.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [url, reload]);
  useEffect(() => { void apiFetch<any>('/v1/member/prayer/categories').then((response) => setCategories(Array.isArray(response?.data) ? response.data : [])).catch(() => undefined); }, []);

  const categoryOptions = categories.map((category) => ({ label: category.name, value: String(category.id) }));
  const columns: DataTableColumn<PrayerRequest>[] = [
    { key: 'number', header: 'No.', value: (row) => rows.findIndex((item) => item.id === row.id) + 1 + ((pagination.page - 1) * 15), className: 'w-16' },
    { key: 'title', header: 'Title', sortable: true, value: (row) => row.title ?? 'Private prayer request', render: (row) => <span className="font-bold">{row.title || 'Private prayer request'}</span> },
    { key: 'category', header: 'Prayer Category', value: (row) => row.category || categories.find((category) => category.id === row.category_id)?.name || 'General Prayer' },
    { key: 'privacy', header: 'Privacy', value: (row) => readable(row.privacy_preference || 'pastor_only'), render: (row) => <span className="capitalize text-[var(--site-muted)]">{readable(row.privacy_preference || 'pastor_only')}</span> },
    { key: 'status', header: 'Status', sortable: true, value: (row) => row.status, render: (row) => statusBadge(row.status) },
    { key: 'created_at', header: 'Created Date', sortable: true, value: (row) => row.created_at, render: (row) => formatDate(row.created_at) },
    { key: 'updated_at', header: 'Last Updated', sortable: true, value: (row) => row.updated_at, render: (row) => formatDate(row.updated_at) },
  ];

  function openNew() { setSelected(null); setDetails(null); setForm(initialForm); setFormError(''); setDialog('new'); }
  async function openDetails(row: PrayerRequest, edit = false) { setSelected(row); setDetails(null); setFormError(''); if (edit) setForm(initialForm); setDialog(edit ? 'edit' : 'view'); setDetailsLoading(true); try { const response = await apiFetch<{ data: PrayerDetails }>(`/v1/member/prayer-requests/${row.id}`); setDetails(response.data); if (edit) setForm({ title: response.data.title ?? '', category_id: response.data.category_id ? String(response.data.category_id) : '', request: response.data.request ?? '', privacy_preference: response.data.privacy_preference ?? 'pastor_only', contact_permission: Boolean(response.data.contact_permission) }); } catch (reason: unknown) { setFormError(reason instanceof Error ? reason.message : 'Unable to load this prayer request.'); } finally { setDetailsLoading(false); } }
  function closeDialog() { if (!saving) setDialog(null); }
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); if (saving || !form.title.trim() || !form.request.trim()) return; setSaving(true); setFormError(''); try { const body = JSON.stringify({ ...form, title: form.title.trim(), request: form.request.trim(), category_id: form.category_id ? Number(form.category_id) : null, privacy_preference: form.privacy_preference || 'pastor_only' }); await apiFetch(dialog === 'edit' && selected ? `/v1/member/prayer-requests/${selected.id}` : '/v1/member/prayer-requests', { method: dialog === 'edit' ? 'PATCH' : 'POST', body }); setNotice(dialog === 'edit' ? 'Prayer request updated.' : 'Prayer request submitted privately.'); setDialog(null); setPage(1); setReload((value) => value + 1); } catch (reason: unknown) { setFormError(reason instanceof ApiError ? reason.message : reason instanceof Error ? reason.message : 'Unable to save your prayer request.'); } finally { setSaving(false); } }
  async function withdraw(row: PrayerRequest) { if (withdrawingId || !window.confirm('Withdraw this prayer request? It will no longer be editable.')) return; setWithdrawingId(row.id); setError(''); try { await apiFetch(`/v1/member/prayer-requests/${row.id}/withdraw`, { method: 'POST' }); setNotice('Prayer request withdrawn.'); setReload((value) => value + 1); } catch (reason: unknown) { setError(reason instanceof Error ? reason.message : 'Unable to withdraw this request.'); } finally { setWithdrawingId(null); } }

  return <div className="min-w-0">
    <MemberPageHeader section="Spiritual Care" title="My Prayer Requests" description="Submit and manage private prayer requests. Sensitive prayer content is never shown in the table and is only available through your protected request details." breadcrumbs={[{ label: 'Member Portal', href: '/member/dashboard' }, { label: 'Spiritual Care' }, { label: 'My Prayer Requests' }]} actions={<button type="button" onClick={openNew} className="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--site-primary)] px-4 py-3 text-sm font-bold text-white shadow-sm hover:opacity-90"><Plus className="h-4 w-4" />New Request</button>} />
    {notice && <p role="status" className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300">{notice}</p>}
    <DataTable title="Request History" description="Only your own authorized prayer-request records are listed." rows={rows} columns={columns} rowKey={(row) => row.id} loading={loading} error={error} onRetry={() => { setError(''); setLoading(true); setReload((value) => value + 1); }} search={search} onSearchChange={(value) => { setPage(1); setSearch(value); }} searchPlaceholder="Search title or reference" filters={[{ key: 'category', label: 'All categories', value: categoryId, options: categoryOptions, onChange: (value) => { setPage(1); setCategoryId(value); } }, { key: 'status', label: 'All statuses', value: status, options: ['submitted', 'under_review', 'assigned', 'in_prayer', 'follow-up', 'resolved', 'withdrawn'].map((value) => ({ label: readable(value), value })), onChange: (value) => { setPage(1); setStatus(value); } }]} page={pagination.page} lastPage={pagination.lastPage} total={pagination.total} onPageChange={setPage} sort={sort} onSortChange={(key, direction) => { setPage(1); setSort({ key, direction }); }} toolbar={<div className="flex flex-wrap items-center gap-2"><label className="flex items-center gap-2 text-xs font-semibold text-[var(--site-muted)]"><CalendarDays className="h-4 w-4" />From<input type="date" aria-label="Created from date" value={dateFrom} onChange={(event) => { setPage(1); setDateFrom(event.target.value); }} className="rounded-xl border border-[var(--site-border)] bg-[var(--site-surface)] px-2 py-2 text-xs text-[var(--site-text)]" /></label><label className="flex items-center gap-2 text-xs font-semibold text-[var(--site-muted)]">To<input type="date" aria-label="Created to date" value={dateTo} onChange={(event) => { setPage(1); setDateTo(event.target.value); }} className="rounded-xl border border-[var(--site-border)] bg-[var(--site-surface)] px-2 py-2 text-xs text-[var(--site-text)]" /></label></div>} actions={(row) => <><button type="button" onClick={() => void openDetails(row)} className="inline-flex items-center gap-1.5 rounded-lg border border-[var(--site-border)] px-2.5 py-1.5 text-xs font-bold text-[var(--site-text)] hover:border-[var(--site-primary)] hover:text-[var(--site-primary)]"><Eye className="h-3.5 w-3.5" />View</button>{editableStatuses.has(row.status) && <button type="button" onClick={() => void openDetails(row, true)} className="inline-flex items-center gap-1.5 rounded-lg border border-[var(--site-border)] px-2.5 py-1.5 text-xs font-bold text-[var(--site-text)] hover:border-[var(--site-primary)] hover:text-[var(--site-primary)]"><Pencil className="h-3.5 w-3.5" />Edit</button>}{withdrawableStatuses.has(row.status) && <button type="button" disabled={withdrawingId === row.id} onClick={() => void withdraw(row)} className="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-bold text-red-700 hover:bg-red-50 disabled:opacity-50 dark:border-red-900/60 dark:text-red-300 dark:hover:bg-red-950/30">{withdrawingId === row.id ? 'Withdrawing…' : 'Withdraw'}</button>}</>} />
    {dialog === 'new' && <PrayerFormDialog form={form} setForm={setForm} categories={categories} editing={false} saving={saving} error={formError} onSubmit={submit} onClose={closeDialog} />}
    {dialog === 'edit' && <PrayerFormDialog form={form} setForm={setForm} categories={categories} editing saving={saving || detailsLoading} error={formError || (detailsLoading ? 'Loading your protected request…' : '')} onSubmit={submit} onClose={closeDialog} />}
    {dialog === 'view' && <Dialog title="Prayer Request Details" onClose={closeDialog}>{detailsLoading ? <div className="mt-6 animate-pulse space-y-3"><div className="h-5 w-1/2 rounded bg-[var(--site-border)]" /><div className="h-28 rounded bg-[var(--site-border)]" /></div> : details ? <div className="mt-6 space-y-5"><div className="flex flex-wrap items-center gap-2">{statusBadge(details.status)}<span className="text-sm text-[var(--site-muted)]">{readable(details.privacy_preference || 'pastor_only')}</span></div><dl className="grid gap-3 text-sm sm:grid-cols-2"><div><dt className="text-[var(--site-muted)]">Title</dt><dd className="mt-1 font-bold">{details.title || 'Private prayer request'}</dd></div><div><dt className="text-[var(--site-muted)]">Category</dt><dd className="mt-1 font-bold">{details.category || categories.find((category) => category.id === details.category_id)?.name || 'General Prayer'}</dd></div><div><dt className="text-[var(--site-muted)]">Created</dt><dd className="mt-1 font-bold">{formatDate(details.created_at)}</dd></div><div><dt className="text-[var(--site-muted)]">Last updated</dt><dd className="mt-1 font-bold">{formatDate(details.updated_at)}</dd></div></dl><div className="rounded-2xl border border-[var(--site-border)] bg-[var(--site-surface-muted)] p-4"><p className="text-xs font-bold uppercase tracking-wide text-[var(--site-muted)]">Prayer request</p><p className="mt-3 whitespace-pre-wrap text-sm leading-7">{details.request || 'No request text is available.'}</p></div></div> : <p role="alert" className="mt-6 text-sm text-red-700">{formError || 'The request details are unavailable.'}</p>}</Dialog>}
  </div>;
}
