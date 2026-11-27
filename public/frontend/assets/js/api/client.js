import { API_BASE_URL, REQUEST_TIMEOUT_MS } from '../config.js';

export class ApiError extends Error {
  constructor(message, { status = 0, code = 'NETWORK_ERROR', errors = {} } = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.code = code;
    this.errors = errors;
  }
}

export async function apiRequest(path, { method = 'GET', body, token } = {}) {
  const headers = { Accept: 'application/json' };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (token) headers.Authorization = `Bearer ${token}`;

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
  let response;
  let payload;

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      credentials: 'same-origin',
      signal: controller.signal,
    });
    payload = await response.json();
  } catch (error) {
    if (error.name === 'AbortError') {
      throw new ApiError('Server terlalu lama merespons. Coba lagi.', { code: 'TIMEOUT' });
    }
    if (response) {
      throw new ApiError(`Respons server tidak valid (HTTP ${response.status}).`, {
        status: response.status, code: 'INVALID_RESPONSE',
      });
    }
    throw new ApiError('Tidak dapat terhubung ke server. Pastikan Laragon sudah berjalan.');
  } finally {
    clearTimeout(timer);
  }

  if (!response.ok || !payload?.success) {
    throw new ApiError(payload?.message || 'Terjadi kesalahan pada server.', {
      status: response.status,
      code: payload?.error_code,
      errors: payload?.errors || {},
    });
  }
  return payload;
}
