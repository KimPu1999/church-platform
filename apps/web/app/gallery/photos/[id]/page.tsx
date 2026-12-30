import { GalleryPhotoPage } from '@/components/step39-41-public';
export default async function Page({ params }: { params: Promise<{ id: string }> }) { return <GalleryPhotoPage id={(await params).id} />; }
