import { PageBanner, PublicShell } from '@/components/site';

export const metadata = { title: 'Terms of Use' };

export default function TermsPage() {
  return <PublicShell><PageBanner eyebrow="YBC" title="Terms of Use" description="Conditions for using the Yangon Baptist Church public website and member portal." /><main className="mx-auto max-w-4xl px-5 py-14 text-sm leading-7 text-ybc-muted lg:px-8"><h2 className="text-2xl font-bold text-ybc-black dark:text-white">Acceptable use</h2><p className="mt-4">Use this platform for genuine church communication, participation and account management. Do not attempt to access another person’s records, bypass authentication or submit misleading information.</p><h2 className="mt-10 text-2xl font-bold text-ybc-black dark:text-white">Member accounts</h2><p className="mt-4">Keep your password and MFA recovery codes private. Portal access is linked to an approved church member identity and may be suspended when access requirements are not met.</p><h2 className="mt-10 text-2xl font-bold text-ybc-black dark:text-white">Content</h2><p className="mt-4">Public content is managed by authorized church staff. Availability of events, services and media may change as the church updates its programme.</p><p className="mt-10 text-xs">Last updated: 30 December 2026</p></main></PublicShell>;
}
