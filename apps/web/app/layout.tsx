import './globals.css';
import type { Metadata } from 'next';
import { ThemeProvider } from '@/components/theme-provider';
import { AuthProvider } from '@/components/auth';
import { BrandingProvider } from '@/components/branding';

export const metadata: Metadata = { title: { default: 'Yangon Baptist Church', template: '%s · Yangon Baptist Church' }, description: 'Yangon Baptist Church — YBC Church Platform.', metadataBase: new URL('http://localhost:3000'), openGraph: { title: 'Yangon Baptist Church', description: 'Yangon Baptist Church — YBC Church Platform.', type: 'website' } };
export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="en" suppressHydrationWarning><body suppressHydrationWarning><ThemeProvider><BrandingProvider><AuthProvider>{children}</AuthProvider></BrandingProvider></ThemeProvider></body></html>;
}
