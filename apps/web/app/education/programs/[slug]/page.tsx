import { EducationProgramPage } from '@/components/step42-43-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <EducationProgramPage slug={(await params).slug} />; }
