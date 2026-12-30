import { BulletinDetailPublicPage } from '@/components/news-public';
export function generateStaticParams() { return []; }
export default async function BulletinDetail({ params }: { params: Promise<{ reference: string }> }) { const { reference } = await params; return <BulletinDetailPublicPage reference={reference} />; }
