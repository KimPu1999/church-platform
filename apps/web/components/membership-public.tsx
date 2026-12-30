'use client';

import Link from 'next/link';
import { useEffect, useState, type FormEvent } from 'react';
import { BadgeCheck, BookOpen, Church, Droplets, FileBadge, HeartHandshake, ShieldCheck, UsersRound } from 'lucide-react';
import { apiFetch } from '@/lib/api';
import { Card } from '@/components/ui';
import { PageBanner, PublicShell, SectionHeading } from '@/components/site';

type MembershipMode = 'home' | 'about' | 'how-to-join' | 'apply' | 'baptism' | 'baptism-request' | 'classes' | 'faq' | 'application-help' | 'verification';
type ContentBlock = { type?: string; title?: string; text?: string; body?: string; question?: string; answer?: string; [key: string]: unknown };
type MembershipData = { page?: { title?: string; seo_description?: string; content_blocks?: ContentBlock[] } | null; pathways?: ContentBlock[]; faqs?: ContentBlock[] };

const modes: Record<Exclude<MembershipMode, 'home' | 'apply' | 'baptism-request' | 'verification'>, { title: string; description: string }> = {
  about: { title: 'Membership at Yangon Baptist Church', description: 'Learn from the church-approved membership information published by YBC.' },
  'how-to-join': { title: 'How to join the YBC church family', description: 'Review the published pathways and contact the church office with any questions.' },
  baptism: { title: 'Baptism at YBC', description: 'Learn about baptism preparation and request guidance from the church office.' },
  classes: { title: 'Membership and baptism classes', description: 'Class schedules and preparation information will appear here when published by the church office.' },
  faq: { title: 'Membership questions', description: 'Answers below are shown only when they have been approved and published by YBC.' },
  'application-help': { title: 'Membership application help', description: 'Need help completing an application? The church office can guide you through the next step.' },
};

export function MembershipPublicPage({ mode }: { mode: MembershipMode }) {
  const [data, setData] = useState<MembershipData>({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    apiFetch<{ data: MembershipData }>('/v1/public/membership')
      .then((response) => setData(response.data ?? {}))
      .catch((reason) => setError(reason instanceof Error ? reason.message : 'Unable to load membership information.'))
      .finally(() => setLoading(false));
  }, []);

  if (mode === 'apply') return <MembershipForm />;
  if (mode === 'baptism-request') return <BaptismRequestForm />;
  if (mode === 'verification') return <CertificateVerification />;

  const pageBlocks = data.page?.content_blocks ?? [];
  const pathways = data.pathways ?? pageBlocks.filter((block) => block.type === 'pathway');
  const faqs = data.faqs ?? pageBlocks.filter((block) => block.type === 'faq');
  const title = mode === 'home' ? 'Become part of the YBC church family' : modes[mode].title;
  const description = mode === 'home' ? 'Learn about church membership, baptism preparation and opportunities to grow in fellowship at Yangon Baptist Church.' : modes[mode].description;

  return <PublicShell>
    <PageBanner eyebrow="Yangon Baptist Church · Membership" title={title} description={description} />
    {error && <p role="status" className="border-b border-red-200 bg-red-50 px-5 py-3 text-center text-sm text-red-700">{error}</p>}
    <main className="bg-[#F5F7FB] px-5 py-14 dark:bg-ybc-black lg:px-8">
      <div className="mx-auto max-w-7xl">
        {mode === 'home' && <>
          <section className="grid gap-5 md:grid-cols-3">
            {[['Learn', 'Understand the church-approved membership pathways.', BookOpen, '/membership/about'], ['Prepare', 'Find published information about classes and baptism preparation.', Droplets, '/membership/baptism'], ['Connect', 'Begin an application or ask the church office for help.', HeartHandshake, '/membership/apply']].map(([label, text, Icon, href]) => <Link href={href as string} key={label as string}><Card className="h-full transition hover:-translate-y-0.5 hover:border-ybc-red"><span className="grid h-12 w-12 place-items-center rounded-xl bg-ybc-yellow text-ybc-black"><Icon /></span><h2 className="mt-5 text-xl font-bold text-ybc-black dark:text-white">{label as string}</h2><p className="mt-3 text-sm leading-7 text-slate-500 dark:text-slate-300">{text as string}</p><span className="mt-5 inline-block text-sm font-bold text-ybc-red">Explore →</span></Card></Link>)}
          </section>
          <section className="mt-14 grid gap-8 lg:grid-cols-[1.2fr_.8fr] lg:items-center"><div><SectionHeading eyebrow="Take the next step" title="A clear, personal path forward." description="Membership questions are handled with care by authorized church staff. Public pages never expose private member records." /><div className="flex flex-wrap gap-3"><Link href="/membership/apply" className="rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white">Apply for membership</Link><Link href="/membership/how-to-join" className="rounded-lg border border-ybc-red px-5 py-3 text-sm font-bold text-ybc-red">Learn how to join</Link><Link href="/membership/baptism/request" className="rounded-lg bg-ybc-yellow px-5 py-3 text-sm font-bold text-ybc-black">Request baptism guidance</Link></div></div><Card className="border-ybc-yellow"><Church className="h-8 w-8 text-ybc-red" /><h2 className="mt-4 text-2xl font-bold text-ybc-black dark:text-white">Church-approved information</h2><p className="mt-3 text-sm leading-7 text-slate-500 dark:text-slate-300">{data.page?.seo_description ?? 'The church office will publish membership information here as it is approved.'}</p></Card></section>
        </>}

        {mode !== 'home' && <section className="mx-auto max-w-4xl"><Card>{loading ? <div className="h-32 animate-pulse rounded-xl bg-slate-100 dark:bg-slate-800" /> : pageBlocks.filter((block) => block.type !== 'pathway' && block.type !== 'faq').length ? <div className="space-y-7">{pageBlocks.filter((block) => block.type !== 'pathway' && block.type !== 'faq').map((block, index) => <div key={index}><h2 className="text-2xl font-bold text-ybc-black dark:text-white">{block.title ?? block.text ?? 'Membership information'}</h2>{(block.body ?? block.text) && <p className="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600 dark:text-slate-300">{(block.body ?? block.text) as string}</p>}</div>)}</div> : <div className="py-8 text-center"><ShieldCheck className="mx-auto h-10 w-10 text-ybc-red" /><h2 className="mt-4 text-xl font-bold text-ybc-black dark:text-white">Information will be published by the church office</h2><p className="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-500">There is no approved public content for this page yet. You can still contact the church office or begin an application.</p></div>}</Card></section>}

        {(mode === 'how-to-join' || mode === 'home') && <section className="mt-14"><SectionHeading eyebrow="Published pathways" title="Ways to begin" />{pathways.length ? <div className="grid gap-5 md:grid-cols-3">{pathways.map((item, index) => <Card key={index}><BadgeCheck className="h-7 w-7 text-ybc-red" /><h3 className="mt-4 text-lg font-bold text-ybc-black dark:text-white">{item.title ?? 'Membership pathway'}</h3><p className="mt-3 text-sm leading-7 text-slate-500">{(item.body ?? item.text ?? '') as string}</p></Card>)}</div> : <p className="text-sm text-slate-500">No membership pathways have been published yet.</p>}</section>}
        {(mode === 'faq' || mode === 'home') && <section className="mt-14"><SectionHeading eyebrow="FAQ" title="Common questions" />{faqs.length ? <div className="grid gap-4">{faqs.map((item, index) => <Card key={index}><h3 className="font-bold text-ybc-black dark:text-white">{item.question ?? item.title ?? 'Question'}</h3><p className="mt-3 text-sm leading-7 text-slate-500">{(item.answer ?? item.body ?? item.text ?? '') as string}</p></Card>)}</div> : <p className="text-sm text-slate-500">No public membership FAQs have been published yet.</p>}</section>}
        {mode === 'application-help' && <Card className="mt-8"><UsersRound className="h-8 w-8 text-ybc-red" /><h2 className="mt-4 text-xl font-bold text-ybc-black dark:text-white">Contact the church office</h2><p className="mt-3 text-sm leading-7 text-slate-500">If you are unsure which pathway applies to you, please contact the church office before submitting an application. Your information will be handled by authorized staff.</p><Link href="/contact" className="mt-5 inline-flex rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white">Contact YBC</Link></Card>}
      </div>
    </main>
  </PublicShell>;
}

function MembershipForm() {
  return <PublicShell><PageBanner eyebrow="Membership application" title="Start a membership conversation" description="Submit your contact details and the church office will review your request." /><ApplicationForm /></PublicShell>;
}

function ApplicationForm() {
  const [done, setDone] = useState(''); const [error, setError] = useState(''); const [busy, setBusy] = useState(false);
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); setBusy(true); setError(''); const values = Object.fromEntries(new FormData(event.currentTarget).entries()); try { const response = await apiFetch<{ data: { reference: string } }>('/v1/public/membership/applications', { method: 'POST', body: JSON.stringify({ ...values, required_consent: true, idempotency_key: crypto.randomUUID() }) }); setDone(response.data.reference); } catch (reason) { setError(reason instanceof Error ? reason.message : 'Unable to submit the application.'); } finally { setBusy(false); } }
  if (done) return <main className="mx-auto max-w-2xl bg-[#F5F7FB] px-5 py-16 dark:bg-ybc-black"><Card className="text-center"><BadgeCheck className="mx-auto h-12 w-12 text-emerald-600" /><h2 className="mt-4 text-2xl font-bold text-ybc-black dark:text-white">Application received</h2><p className="mt-3 text-sm leading-7 text-slate-500">Keep this reference for the church office: <strong>{done}</strong></p><Link href="/membership" className="mt-6 inline-flex rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white">Return to membership</Link></Card></main>;
  return <main className="bg-[#F5F7FB] px-5 py-14 dark:bg-ybc-black"><Card className="mx-auto max-w-2xl"><form onSubmit={submit} className="space-y-5"><Field label="Full name" name="applicant_name" required /><div className="grid gap-5 sm:grid-cols-2"><Field label="Email" name="applicant_email" type="email" required /><Field label="Phone" name="applicant_phone" /></div><label className="block text-sm font-semibold">Membership pathway<select name="membership_category" defaultValue="new_member" className="mt-2 w-full rounded-xl border px-4 py-3 font-normal dark:border-slate-700 dark:bg-slate-800"><option value="new_member">New member</option><option value="active_member">Active member</option><option value="associate_member">Associate member</option><option value="transferred_member">Transferred member</option><option value="visiting_member">Visiting member</option></select></label><Field label="Previous church (optional)" name="previous_church" /><Field label="Fellowship preference (optional)" name="fellowship_preference" /><label className="flex gap-3 text-xs leading-5 text-slate-500"><input type="checkbox" required className="mt-1 accent-red-600" />I consent to Yangon Baptist Church storing this request for membership follow-up.</label>{error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}<button disabled={busy} className="w-full rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white disabled:opacity-60">{busy ? 'Submitting…' : 'Submit application'}</button></form></Card></main>;
}

function BaptismRequestForm() {
  const [done, setDone] = useState(''); const [error, setError] = useState(''); const [busy, setBusy] = useState(false);
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); setBusy(true); setError(''); const values = Object.fromEntries(new FormData(event.currentTarget).entries()); try { const response = await apiFetch<{ data: { reference: string } }>('/v1/public/baptism/requests', { method: 'POST', body: JSON.stringify({ ...values, consent_status: true }) }); setDone(response.data.reference); } catch (reason) { setError(reason instanceof Error ? reason.message : 'Unable to submit the request.'); } finally { setBusy(false); } }
  return <PublicShell><PageBanner eyebrow="Baptism request" title="Request baptism guidance" description="The church office will help you understand preparation and the next available steps." /><main className="bg-[#F5F7FB] px-5 py-14 dark:bg-ybc-black"><Card className="mx-auto max-w-2xl">{done ? <div className="py-8 text-center"><Droplets className="mx-auto h-12 w-12 text-ybc-red" /><h2 className="mt-4 text-2xl font-bold">Request received</h2><p className="mt-3 text-sm text-slate-500">Reference: <strong>{done}</strong></p></div> : <form onSubmit={submit} className="space-y-5"><Field label="Full name" name="applicant_name" required /><div className="grid gap-5 sm:grid-cols-2"><Field label="Email" name="applicant_email" type="email" required /><Field label="Phone" name="phone" /></div><Field label="Preferred date (optional)" name="requested_date" type="date" /><Field label="Preferred location (optional)" name="location" /><label className="block text-sm font-semibold">Message (optional)<textarea name="message" rows={4} className="mt-2 w-full rounded-xl border px-4 py-3 font-normal dark:border-slate-700 dark:bg-slate-800" /></label><label className="flex gap-3 text-xs leading-5 text-slate-500"><input type="checkbox" required className="mt-1 accent-red-600" />I consent to Yangon Baptist Church using these details to respond to my baptism request.</label>{error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}<button disabled={busy} className="w-full rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white disabled:opacity-60">{busy ? 'Submitting…' : 'Request guidance'}</button></form>}</Card></main></PublicShell>;
}

function CertificateVerification() {
  const [number, setNumber] = useState(''); const [result, setResult] = useState<{ certificate_number: string; certificate_type: string; status: string; issued_at?: string } | null>(null); const [error, setError] = useState('');
  async function submit(event: FormEvent) { event.preventDefault(); setError(''); setResult(null); try { const response = await apiFetch<{ data: typeof result }>('/v1/public/membership/verify-certificate', { method: 'POST', body: JSON.stringify({ certificate_number: number }) }); setResult(response.data); } catch (reason) { setError(reason instanceof Error ? reason.message : 'Certificate not found.'); } }
  return <PublicShell><PageBanner eyebrow="Certificate verification" title="Verify a YBC certificate" description="Enter the certificate number printed on the church-issued certificate." /><main className="bg-[#F5F7FB] px-5 py-14 dark:bg-ybc-black"><Card className="mx-auto max-w-xl"><form onSubmit={submit} className="flex gap-3"><input value={number} onChange={(event) => setNumber(event.target.value)} required placeholder="YBC-CERT-…" className="min-w-0 flex-1 rounded-xl border px-4 py-3 dark:border-slate-700 dark:bg-slate-800" /><button className="rounded-lg bg-ybc-red px-5 py-3 text-sm font-bold text-white">Verify</button></form>{error && <p role="alert" className="mt-5 rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}{result && <div className="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900"><FileBadge className="h-7 w-7" /><p className="mt-3 font-bold">Certificate found</p><p className="mt-2">{result.certificate_number} · {result.certificate_type} · {result.status}</p></div>}<p className="mt-6 text-xs leading-5 text-slate-500">Verification confirms the certificate record only. It does not expose private member information.</p></Card></main></PublicShell>;
}

function Field({ label, name, type = 'text', required = false }: { label: string; name: string; type?: string; required?: boolean }) { return <label className="block text-sm font-semibold">{label}<input name={name} type={type} required={required} className="mt-2 w-full rounded-xl border px-4 py-3 font-normal dark:border-slate-700 dark:bg-slate-800" /></label>; }
