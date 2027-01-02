'use client';

import type { ReactNode } from 'react';
import { AuthGuard } from '@/components/auth';
import { AdminShell } from '@/components/admin-shell';
import { SiteThemeProvider } from '@/components/theme-provider';

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <AuthGuard workspace="admin" roles={['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer']}>
      <SiteThemeProvider site="admin"><AdminShell>{children}</AdminShell></SiteThemeProvider>
    </AuthGuard>
  );
}
