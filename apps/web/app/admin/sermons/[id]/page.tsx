import SermonPlaceholder from '@/components/sermon-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <SermonPlaceholder title={`Sermon #${id}`} description="Sermon overview, approved media, scripture references, publication state, history, and analytics are backed by the Phase 13 API." />; }
