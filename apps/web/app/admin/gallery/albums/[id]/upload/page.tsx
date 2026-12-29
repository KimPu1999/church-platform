import { GalleryUpload } from '@/components/gallery-management';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <GalleryUpload albumId={id} />; }
