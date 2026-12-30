const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api').replace(/\/$/, '');

function apiBaseUrl(): string {
  if (typeof window !== 'undefined' && (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1')) {
    return `${window.location.protocol}//${window.location.hostname}:8001/api`;
  }
  return API_URL;
}

function apiRootUrl(): string { return apiBaseUrl().replace(/\/api\/?$/, ''); }

export class ApiError extends Error {
  constructor(message: string, public readonly status = 0, public readonly errors: Record<string, string[]> = {}) { super(message); this.name = 'ApiError'; }
}

async function ensureCsrf() {
  if (typeof document === 'undefined') return;
  try {
    const response = await fetch(`${apiRootUrl()}/sanctum/csrf-cookie`, { credentials: 'include', headers: { Accept: 'application/json' } });
    if (!response.ok) throw new ApiError('Unable to initialize secure session protection.', response.status);
  } catch (error) {
    if (error instanceof ApiError) throw error;
    throw new ApiError('The church API is unreachable. Start Laravel and check NEXT_PUBLIC_API_URL.');
  }
}

function xsrfToken(): string {
  if (typeof document === 'undefined') return '';
  const value = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1] ?? '';
  try { return decodeURIComponent(value); } catch { return value; }
}

export async function apiFetch<T>(path: string, init: RequestInit = {}): Promise<T> {
  if (init.method && init.method !== 'GET') await ensureCsrf();
  const isFormData = typeof FormData !== 'undefined' && init.body instanceof FormData;
  const send = () => fetch(`${apiBaseUrl()}${path}`, { ...init, credentials: 'include', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(isFormData ? {} : { 'Content-Type': 'application/json' }), ...(xsrfToken() ? { 'X-XSRF-TOKEN': xsrfToken() } : {}), ...(init.headers ?? {}) } });
  let response: Response;
  try { response = await send(); } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') throw error;
    throw new ApiError('The church API is unreachable. Check that Laravel is running and the API URL is correct.');
  }
  if (response.status === 419 && init.method && init.method !== 'GET') {
    await ensureCsrf();
    try { response = await send(); } catch (error) {
      if (error instanceof DOMException && error.name === 'AbortError') throw error;
      throw new ApiError('The church API is unreachable. Check that Laravel is running and the API URL is correct.');
    }
  }
  const body = response.status === 204 ? {} : await response.json().catch(() => ({}));
  if (!response.ok) {
    if (response.status === 401 && typeof window !== 'undefined') window.dispatchEvent(new CustomEvent('church:session-expired'));
    const errors = (body.errors ?? {}) as Record<string, string[]>;
    const validation = Object.values(errors).flat().join(' ');
    const message = body.message || validation || ({ 401: 'Your session has expired. Please sign in again.', 403: 'You do not have permission to perform this action.', 404: 'The requested record was not found.', 409: 'This action conflicts with an existing record.', 419: 'Your secure session expired. Refresh the page and try again.', 422: 'Please review the highlighted fields.' } as Record<number, string>)[response.status] || `Request failed (${response.status}).`;
    throw new ApiError(message, response.status, errors);
  }
  return body as T;
}

export { API_URL };
