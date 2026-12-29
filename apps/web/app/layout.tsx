import './globals.css';
import type { Metadata } from 'next';
import { ThemeProvider } from '@/components/theme-provider';
import { AuthProvider } from '@/components/auth';

export const metadata: Metadata = { title: { default: 'Grace Community Church', template: '%s · Grace Community Church' }, description: 'A welcoming church community growing together in faith, serving Yangon, and making room for every story.', metadataBase: new URL('http://localhost:3000'), openGraph: { title: 'Grace Community Church', description: 'A welcoming church community in Yangon.', type: 'website' } };
export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="en" suppressHydrationWarning><body suppressHydrationWarning><ThemeProvider><AuthProvider>{children}</AuthProvider></ThemeProvider></body></html>;
}
