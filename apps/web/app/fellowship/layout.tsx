'use client';
import { AuthGuard } from '@/components/auth';
export default function FellowshipLayout({children}:{children:React.ReactNode}){return <AuthGuard roles={['fellowship_leader','church_admin','pastor','church_secretary','super_admin']}>{children}</AuthGuard>}
