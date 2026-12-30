import { MinistryDetailPage } from '@/components/public-programmes';
export default async function MinistryDetail({ params }: { params: Promise<{ slug: string }> }) { const { slug } = await params; return <MinistryDetailPage slug={slug} />; }
