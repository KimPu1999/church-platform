import Link from 'next/link';
import { GalleryPlaceholder } from '@/components/gallery-placeholder';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { const { id } = await params; return <GalleryPlaceholder title={`Album #${id}`} description="Album details, approval actions, and photo management are available through the gallery API. Use the upload workspace to add photos." />; }
