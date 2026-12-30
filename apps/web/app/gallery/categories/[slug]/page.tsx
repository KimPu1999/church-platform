import { PublicGalleryPage } from '@/components/public-gallery-premium';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <PublicGalleryPage initialCategory={(await params).slug} />; }
