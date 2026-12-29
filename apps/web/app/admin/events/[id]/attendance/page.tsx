import EventPlaceholder from '@/components/event-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <EventPlaceholder title={`Attendance #${id}`} description="Use the existing Phase 09 attendance session API here; event attendance remains distinct from registration." />; }
