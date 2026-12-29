import EventPlaceholder from '@/components/event-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <EventPlaceholder title={`Event #${id}`} description="Event overview, approval actions, registration summary, and linked workflows are backed by the event API." />; }
