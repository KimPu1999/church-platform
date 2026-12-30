import { MinistryLeadersPage } from '@/components/step39-41-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <MinistryLeadersPage slug={(await params).slug} />; }
