import { AnalyticsDataset } from '@/components/analytics-dataset';
export const metadata = { title: 'Analytics Dataset | YBC Admin' };
export default async function Page({ params }: { params: Promise<{ dataset: string }> }) { const { dataset } = await params; return <AnalyticsDataset dataset={dataset} />; }
