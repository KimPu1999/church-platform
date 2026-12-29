import { MemberLayout } from '@/components/member-portal';

export default function Layout({ children }: { children: React.ReactNode }) {
  return <MemberLayout>{children}</MemberLayout>;
}
