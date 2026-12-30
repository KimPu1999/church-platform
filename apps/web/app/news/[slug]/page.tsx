import { NewsDetailPublicPage } from '@/components/news-public';
export function generateStaticParams() { return []; }
export default async function NewsDetail({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <NewsDetailPublicPage slug={slug} />; }
