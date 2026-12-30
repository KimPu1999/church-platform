import { SermonSeriesPublicPage } from '@/components/sermon-series-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <SermonSeriesPublicPage slug={slug} />; }
