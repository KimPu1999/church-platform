import { NewsletterDetailPublicPage } from '@/components/news-public';
export function generateStaticParams() { return []; }
export default async function NewsletterDetail({ params }: { params: Promise<{ reference: string }> }) { const { reference } = await params; return <NewsletterDetailPublicPage reference={reference} />; }
