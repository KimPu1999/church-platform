const API_URL = process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api';
const API_ROOT = API_URL.replace(/\/api\/?$/, '');

async function ensureCsrf() { if (typeof document === 'undefined') return; await fetch(`${API_ROOT}/sanctum/csrf-cookie`, { credentials: 'include' }).catch(() => undefined); }

export async function apiFetch<T>(path: string, init: RequestInit = {}): Promise<T> {
  if (init.method && init.method !== 'GET') await ensureCsrf();
  const csrf = typeof document !== 'undefined' ? decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '') : '';
  const isFormData = typeof FormData !== 'undefined' && init.body instanceof FormData;
  const response = await fetch(`${API_URL}${path}`, { ...init, credentials: 'include', headers: { Accept: 'application/json', ...(isFormData ? {} : { 'Content-Type': 'application/json' }), ...(csrf ? { 'X-XSRF-TOKEN': csrf } : {}), ...(init.headers ?? {}) } });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(body.message || Object.values(body.errors ?? {}).flat().join(' ') || 'Something went wrong.');
  return body as T;
}

export { API_URL };
