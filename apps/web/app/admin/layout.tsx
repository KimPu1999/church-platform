'use client';
import { AuthGuard } from '@/components/auth';
export default function AdminLayout({ children }: { children: React.ReactNode }) { return <AuthGuard roles={['super_admin', 'church_admin', 'pastor', 'church_secretary', 'media_admin', 'finance_officer']}>{children}</AuthGuard>; }
