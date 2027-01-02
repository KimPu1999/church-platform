'use client';

import { useMemo, useState, type ReactNode } from 'react';

export type DataTableColumn<T> = {
  key: string;
  header: string;
  sortable?: boolean;
  className?: string;
  value?: (row: T) => unknown;
  render?: (row: T) => ReactNode;
};

export type DataTableFilter = {
  key: string;
  label: string;
  value: string;
  options: { label: string; value: string }[];
  onChange: (value: string) => void;
};

type DataTableProps<T> = {
  rows: T[];
  columns: DataTableColumn<T>[];
  rowKey: (row: T) => string | number;
  title?: string;
  description?: string;
  loading?: boolean;
  error?: string;
  emptyMessage?: string;
  search?: string;
  searchPlaceholder?: string;
  onSearchChange?: (value: string) => void;
  filters?: DataTableFilter[];
  page?: number;
  lastPage?: number;
  total?: number;
  onPageChange?: (page: number) => void;
  sort?: { key: string; direction: 'asc' | 'desc' };
  onSortChange?: (key: string, direction: 'asc' | 'desc') => void;
  actions?: (row: T) => ReactNode;
  exportFileName?: string;
  exportUrl?: string;
  toolbar?: ReactNode;
  onRetry?: () => void;
};

const control = 'rounded-xl border border-[var(--site-border)] bg-[var(--site-surface)] px-3 py-2.5 text-sm text-[var(--site-text)] outline-none transition focus-visible:ring-2 focus-visible:ring-[var(--site-focus)]';

function displayValue(value: unknown): string {
  if (value === null || value === undefined || value === '') return '—';
  if (typeof value === 'boolean') return value ? 'Yes' : 'No';
  return String(value);
}

function downloadRows<T>(rows: T[], columns: DataTableColumn<T>[], fileName: string, mime: string, separator: string) {
  const escape = (value: unknown) => `"${displayValue(value).replaceAll('"', '""').replaceAll('\n', ' ')}"`;
  const content = [columns.map((column) => escape(column.header)).join(separator), ...rows.map((row) => columns.map((column) => escape(column.value ? column.value(row) : '')).join(separator))].join('\n');
  const blob = new Blob([content], { type: mime });
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement('a');
  anchor.href = url;
  anchor.download = fileName;
  anchor.click();
  URL.revokeObjectURL(url);
}

export function ConfirmActionButton({ label, confirmMessage, onConfirm, disabled = false }: { label: string; confirmMessage: string; onConfirm: () => void | Promise<void>; disabled?: boolean }) {
  const [working, setWorking] = useState(false);
  async function confirm() {
    if (working || disabled || !window.confirm(confirmMessage)) return;
    setWorking(true);
    try { await onConfirm(); } finally { setWorking(false); }
  }
  return <button type="button" disabled={disabled || working} onClick={() => void confirm()} className="rounded-lg border border-[var(--site-border)] px-2.5 py-1.5 text-xs font-bold text-[var(--site-text)] transition hover:border-[var(--site-primary)] hover:text-[var(--site-primary)] disabled:cursor-not-allowed disabled:opacity-50">{working ? 'Working…' : label}</button>;
}

export function DataTable<T>({ rows, columns, rowKey, title, description, loading = false, error, emptyMessage = 'No records found.', search, searchPlaceholder = 'Search records…', onSearchChange, filters = [], page = 1, lastPage = 1, total, onPageChange, sort, onSortChange, actions, exportFileName = 'export', exportUrl, toolbar, onRetry }: DataTableProps<T>) {
  const [exporting, setExporting] = useState(false);
  const exportColumns = useMemo(() => columns.filter((column) => column.value), [columns]);
  const canExport = rows.length > 0 && exportColumns.length > 0;

  async function exportData() {
    if (!canExport || exporting) return;
    setExporting(true);
    try { downloadRows(rows, exportColumns, `${exportFileName}.csv`, 'text/csv;charset=utf-8', ','); downloadRows(rows, exportColumns, `${exportFileName}.xls`, 'application/vnd.ms-excel;charset=utf-8', '\t'); } finally { setExporting(false); }
  }

  return <section className="rounded-2xl border border-[var(--site-border)] bg-[var(--site-surface)] p-4 shadow-sm sm:p-5">
    {(title || description || toolbar) && <div className="mb-5 flex flex-col justify-between gap-4 lg:flex-row lg:items-end"><div>{title && <h2 className="text-xl font-bold text-[var(--site-text)]">{title}</h2>}{description && <p className="mt-1 text-sm text-[var(--site-muted)]">{description}</p>}</div>{toolbar && <div className="flex flex-wrap gap-2">{toolbar}</div>}</div>}
    {(onSearchChange || filters.length || canExport || exportUrl) && <div className="mb-5 flex flex-col gap-3 lg:flex-row">{onSearchChange && <input aria-label="Search records" value={search ?? ''} onChange={(event) => onSearchChange(event.target.value)} placeholder={searchPlaceholder} className={`${control} min-w-0 flex-1`} />}{filters.map((filter) => <select key={filter.key} aria-label={filter.label} value={filter.value} onChange={(event) => filter.onChange(event.target.value)} className={control}><option value="">{filter.label}</option>{filter.options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}</select>)}{(canExport || exportUrl) && <div className="flex gap-2"><button type="button" disabled={!canExport || exporting} onClick={() => void exportData()} className={`${control} font-semibold disabled:cursor-not-allowed disabled:opacity-50`}>{exporting ? 'Exporting…' : 'CSV/XLS'}</button>{exportUrl && <a href={exportUrl} className={`${control} font-semibold`}>Server CSV</a>}</div>}</div>}
    {error && <div role="alert" className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-sm text-red-700"><span>{error}</span>{onRetry && <button type="button" onClick={onRetry} className="font-bold underline">Retry</button>}</div>}
    <div className="overflow-x-auto"><table className="w-full min-w-[720px] text-left text-sm"><thead className="border-b border-[var(--site-border)] text-xs uppercase tracking-wide text-[var(--site-muted)]"><tr>{columns.map((column) => <th key={column.key} className={`px-3 py-3 font-bold ${column.className ?? ''}`}>{column.sortable && onSortChange ? <button type="button" onClick={() => onSortChange(column.key, sort?.key === column.key && sort.direction === 'asc' ? 'desc' : 'asc')} className="font-bold hover:text-[var(--site-primary)]">{column.header}{sort?.key === column.key ? ` ${sort.direction === 'asc' ? '↑' : '↓'}` : ''}</button> : column.header}</th>)}{actions && <th className="px-3 py-3 font-bold">Actions</th>}</tr></thead><tbody className="divide-y divide-[var(--site-border)]">{loading ? Array.from({ length: 5 }, (_, index) => <tr key={`skeleton-${index}`} aria-hidden="true">{Array.from({ length: columns.length + (actions ? 1 : 0) }, (_, cell) => <td key={cell} className="px-3 py-5"><div className="h-4 animate-pulse rounded bg-[var(--site-surface-muted)]" /></td>)}</tr>) : rows.map((row) => <tr key={rowKey(row)} className="transition hover:bg-[var(--site-hover)]">{columns.map((column) => <td key={column.key} className={`px-3 py-4 text-[var(--site-text)] ${column.className ?? ''}`}>{column.render ? column.render(row) : displayValue(column.value ? column.value(row) : '')}</td>)}{actions && <td className="px-3 py-4"><div className="flex flex-wrap items-center gap-2">{actions(row)}</div></td>}</tr>)}{!loading && !rows.length && <tr><td colSpan={columns.length + (actions ? 1 : 0)} className="px-3 py-14 text-center text-[var(--site-muted)]">{emptyMessage}</td></tr>}</tbody></table></div>
    {onPageChange && <div className="mt-5 flex flex-col gap-3 border-t border-[var(--site-border)] pt-4 text-sm sm:flex-row sm:items-center sm:justify-between"><span className="text-[var(--site-muted)]">Page {page} of {Math.max(lastPage, 1)}{total === undefined ? '' : ` · ${total.toLocaleString()} records`}</span><div className="flex gap-2"><button type="button" disabled={page <= 1} onClick={() => onPageChange(page - 1)} className={`${control} disabled:cursor-not-allowed disabled:opacity-40`}>Previous</button><button type="button" disabled={page >= lastPage} onClick={() => onPageChange(page + 1)} className={`${control} disabled:cursor-not-allowed disabled:opacity-40`}>Next</button></div></div>}
  </section>;
}
