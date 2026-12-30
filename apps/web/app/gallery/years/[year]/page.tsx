import { PublicGalleryPage } from '@/components/public-gallery-premium';
export default async function Page({ params }: { params: Promise<{ year: string }> }) { return <PublicGalleryPage initialYear={(await params).year} />; }
