import { GalleryPlaceholder } from '@/components/gallery-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <GalleryPlaceholder title={`Fellowship album #${id}`} />; }
