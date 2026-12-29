import PrayerPlaceholder from '@/components/prayer-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <PrayerPlaceholder title={`Prayer assignment #${id}`} />; }
