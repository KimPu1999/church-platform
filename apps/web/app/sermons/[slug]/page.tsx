import { SermonDetailPage } from '@/components/public-programmes';
export default async function SermonDetail({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <SermonDetailPage slug={slug} />; }
