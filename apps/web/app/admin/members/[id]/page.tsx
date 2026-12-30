import MemberProfile from '@/components/member-profile';
import MemberPortalAccess from '@/components/member-portal-access';

export default async function MemberPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <><MemberProfile id={id} /><main className="bg-[#f5f6f8] px-5 pb-8 dark:bg-slate-950"><div className="mx-auto max-w-6xl"><MemberPortalAccess memberId={id} /></div></main></>;
}
