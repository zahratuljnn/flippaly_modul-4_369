// [MODUL 6] Semua request fetch lewat fungsi ini, jadi token & error ditangani di satu tempat.
import { API_BASE_URL } from './config.js';

const TOKEN_KEY = 'flipplay_token';

// [2.1] Penyimpanan token JWT
export const getToken = () => localStorage.getItem(TOKEN_KEY);
export const setToken = (token) => localStorage.setItem(TOKEN_KEY, token);
export const clearToken = () => localStorage.removeItem(TOKEN_KEY);

// Error yang membawa status HTTP dan daftar error per field (untuk 422)
export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

export async function api(path, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };

  // [2.2] Lampirkan token. Route public akan mengabaikannya.
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  // [3.1] FormData: JANGAN set Content-Type, browser yang mengisi boundary-nya
  if (body && !(body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
    body = JSON.stringify(body);
  }

  let response;
  try {
    response = await fetch(`${API_BASE_URL}${path}`, { method, headers, body });
  } catch {
    // fetch hanya gagal total kalau server mati, tidak ada koneksi, atau diblokir CORS
    throw new ApiError('Tidak bisa menghubungi server. Cek apakah backend jalan dan CORS benar.', 0);
  }

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    throw new ApiError(data.message || `Request gagal (${response.status}).`, response.status, data.errors);
  }

  return data;
}
