import { EducationCoursePage } from '@/components/step42-43-public';
export default async function Page({ params }: { params: Promise<{ slug: string }> }) { return <EducationCoursePage slug={(await params).slug} />; }
