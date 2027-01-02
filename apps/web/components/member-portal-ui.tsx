'use client';

import { AlertCircle, ChevronRight, LoaderCircle } from 'lucide-react';
import Link from 'next/link';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui';

export function MemberPageHeader({
  section = 'Member Portal',
  title,
  description,
  breadcrumbs = [],
  actions,
}: {
  section?: string;
  title: string;
  description?: string;
  breadcrumbs?: { label: string; href?: string }[];
  actions?: ReactNode;
}) {
  return <header className="mb-7 flex flex-col justify-between gap-5 lg:flex-row lg:items-end">
    <div className="min-w-0">
      <nav aria-label="Breadcrumb" className="mb-3 flex flex-wrap items-center gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
        {breadcrumbs.map((crumb, index) => <span key={`${crumb.label}-${index}`} className="inline-flex items-center gap-1">
          {index > 0 && <ChevronRight className="h-3.5 w-3.5 text-slate-300 dark:text-slate-600" />}
          {crumb.href ? <Link href={crumb.href} className="hover:text-ybc-red">{crumb.label}</Link> : <span>{crumb.label}</span>}
        </span>)}
        {!breadcrumbs.length && <span>YBC Member Portal</span>}
      </nav>
      <p className="text-[11px] font-bold uppercase tracking-[.18em] text-ybc-gold">{section}</p>
      <h1 className="mt-2 font-serif text-3xl font-bold tracking-tight text-ybc-burgundy dark:text-white sm:text-4xl">{title}</h1>
      {description && <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-300">{description}</p>}
    </div>
    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
  </header>;
}

export function MemberCard({ className = '', children }: { className?: string; children: ReactNode }) {
  return <Card className={`rounded-2xl border-slate-200 p-5 shadow-sm dark:border-[#263449] dark:bg-[#141F30] sm:p-6 ${className}`}>{children}</Card>;
}

export function MemberSection({ title, description, actions, children, className = '' }: { title: string; description?: string; actions?: ReactNode; children: ReactNode; className?: string }) {
  return <section className={`min-w-0 ${className}`}><div className="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-end"><div><h2 className="text-xl font-bold text-slate-900 dark:text-white">{title}</h2>{description && <p className="mt-1 text-sm text-slate-600 dark:text-slate-300">{description}</p>}</div>{actions}</div>{children}</section>;
}

export function MemberStatusBadge({ status, tone = 'neutral' }: { status: string; tone?: 'success' | 'warning' | 'danger' | 'neutral' }) {
  const tones = { success: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300', warning: 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300', danger: 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300', neutral: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' };
  return <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold capitalize ${tones[tone]}`}>{status.replaceAll('_', ' ')}</span>;
}

export function MemberEmptyState({ title = 'Nothing here yet', description = 'There is no information to show right now.', action }: { title?: string; description?: string; action?: ReactNode }) {
  return <div className="rounded-2xl border border-dashed border-slate-300 px-5 py-12 text-center dark:border-slate-700"><p className="font-semibold text-slate-800 dark:text-white">{title}</p><p className="mx-auto mt-2 max-w-md text-sm text-slate-500 dark:text-slate-400">{description}</p>{action && <div className="mt-5">{action}</div>}</div>;
}

export function MemberErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-200"><div className="flex items-start gap-3"><AlertCircle className="mt-0.5 h-5 w-5 shrink-0" /><div className="min-w-0"><p>{message}</p>{onRetry && <button onClick={onRetry} className="mt-3 rounded-lg bg-red-700 px-3 py-2 text-xs font-bold text-white hover:bg-red-800">Try again</button>}</div></div></div>;
}

export function MemberLoadingSkeleton({ rows = 3 }: { rows?: number }) {
  return <div aria-label="Loading" className="space-y-3">{Array.from({ length: rows }, (_, index) => <div key={index} className="h-16 animate-pulse rounded-2xl bg-slate-200 dark:bg-[#141F30]" />)}<span className="sr-only"><LoaderCircle className="animate-spin" />Loading</span></div>;
}

export function MemberAvatar({ name, src, size = 'md' }: { name?: string | null; src?: string | null; size?: 'sm' | 'md' | 'lg' }) {
  const sizes = { sm: 'h-9 w-9 text-xs', md: 'h-12 w-12 text-base', lg: 'h-16 w-16 text-xl' };
  return <span role={src ? 'img' : undefined} aria-label={src ? `${name ?? 'Member'} avatar` : undefined} className={`grid shrink-0 place-items-center overflow-hidden rounded-full border-2 border-ybc-gold bg-ybc-red bg-cover bg-center font-bold text-white ${sizes[size]}`} style={src ? { backgroundImage: `url(${src})` } : undefined}>{!src && (name?.trim()?.[0] ?? 'M').toUpperCase()}</span>;
}

export function MemberActionButton({ children, variant = 'primary', ...props }: React.ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'secondary' | 'gold' }) {
  const styles = { primary: 'bg-ybc-red text-white hover:bg-ybc-red-hover', secondary: 'border border-slate-200 bg-white text-slate-800 hover:border-ybc-red dark:border-[#263449] dark:bg-[#141F30] dark:text-white', gold: 'bg-ybc-yellow text-ybc-black hover:brightness-95' };
  return <button {...props} className={`rounded-xl px-4 py-2.5 text-sm font-bold transition disabled:cursor-not-allowed disabled:opacity-50 ${styles[variant]} ${props.className ?? ''}`}>{children}</button>;
}

export function MemberDataTable({ children, minWidth = 'min-w-[680px]' }: { children: ReactNode; minWidth?: string }) {
  return <div className="overflow-x-auto rounded-2xl border border-slate-200 dark:border-[#263449]"><table className={`w-full ${minWidth} text-left text-sm`}>{children}</table></div>;
}
