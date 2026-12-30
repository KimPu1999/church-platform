import { WorshipServicePage } from '@/components/step42-43-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <WorshipServicePage slug={(await params).slug} />; }
