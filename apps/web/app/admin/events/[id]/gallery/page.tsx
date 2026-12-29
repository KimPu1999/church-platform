import EventPlaceholder from '@/components/event-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <EventPlaceholder title={`Event gallery #${id}`} description="Event albums use the Phase 11 gallery approval and consent workflow." />; }
