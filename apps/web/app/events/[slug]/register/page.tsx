import { EventDetailPage } from '@/components/public-programmes';
export const metadata = { title: 'Event Registration | Yangon Baptist Church' };
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <EventDetailPage slug={slug} />; }
