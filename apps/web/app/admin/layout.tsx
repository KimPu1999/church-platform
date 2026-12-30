'use client';

import type { ReactNode } from 'react';
import { AuthGuard } from '@/components/auth';
import { AdminShell } from '@/components/admin-shell';

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <AuthGuard roles={['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer']}>
      <AdminShell>{children}</AdminShell>
    </AuthGuard>
  );
}
