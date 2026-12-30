import { AnnouncementDetailPublicPage } from '@/components/public-community';
export function generateStaticParams() { return []; }
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <AnnouncementDetailPublicPage slug={slug} />; }
