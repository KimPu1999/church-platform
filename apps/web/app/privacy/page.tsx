import { PageBanner, PublicShell } from '@/components/site';

export const metadata = { title: 'Privacy Policy' };

export default function PrivacyPage() {
  return <PublicShell><PageBanner eyebrow="YBC" title="Privacy Policy" description="How Yangon Baptist Church handles information submitted through this platform." /><main className="mx-auto max-w-4xl px-5 py-14 text-sm leading-7 text-ybc-muted lg:px-8"><h2 className="text-2xl font-bold text-ybc-black dark:text-white">Information we collect</h2><p className="mt-4">We collect only the information needed to respond to church enquiries, plan visits, provide member services, manage attendance and maintain secure accounts.</p><h2 className="mt-10 text-2xl font-bold text-ybc-black dark:text-white">How information is used</h2><p className="mt-4">Information is used by authorized Yangon Baptist Church staff for the church purpose connected to the request. Private member, prayer and giving records are protected by account permissions.</p><h2 className="mt-10 text-2xl font-bold text-ybc-black dark:text-white">Your choices</h2><p className="mt-4">Members can manage available privacy preferences in the member portal and may contact the church office to request a correction or ask about their records.</p><p className="mt-10 text-xs">Last updated: 30 December 2026</p></main></PublicShell>;
}
