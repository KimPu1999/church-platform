import { MinistryJoinPage } from '@/components/step39-41-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <MinistryJoinPage slug={(await params).slug} />; }
