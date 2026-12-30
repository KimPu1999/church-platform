import MemberPortalAccess from '@/components/member-portal-access';

export default async function MemberPortalAccessPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <main className="min-h-screen bg-[#f5f6f8] px-5 py-8 dark:bg-slate-950"><div className="mx-auto max-w-3xl"><MemberPortalAccess memberId={id} /></div></main>;
}
