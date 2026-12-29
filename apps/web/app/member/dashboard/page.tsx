import { AuthGuard } from '@/components/auth';
import { MemberPortalDashboard } from '@/components/member-portal';
export const metadata = { title: 'Member Dashboard | Church Portal' };
export default function Page() { return <AuthGuard><MemberPortalDashboard /></AuthGuard>; }
