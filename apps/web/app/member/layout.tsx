import { MemberLayout } from '@/components/member-portal';
import { SiteThemeProvider } from '@/components/theme-provider';

export default function Layout({ children }: { children: React.ReactNode }) {
  return <SiteThemeProvider site="member"><MemberLayout>{children}</MemberLayout></SiteThemeProvider>;
}
