import { EventDetailPage } from '@/components/public-programmes';
export default async function EventDetail({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <EventDetailPage slug={slug} />; }
