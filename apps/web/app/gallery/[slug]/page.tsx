import { PublicGalleryAlbumPage } from '@/components/public-gallery-premium';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <PublicGalleryAlbumPage slug={slug} />; }
