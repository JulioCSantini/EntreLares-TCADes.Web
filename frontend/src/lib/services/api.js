const baseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api';

export function assetUrl(path) {
  return path.startsWith('/') ? new URL(path, baseUrl).toString() : path;
}

export async function api(path, options = {}) {
  const token = localStorage.getItem('entrelares_token');
  const headers = new Headers(options.headers || {});

  if (token) headers.set('Authorization', `Bearer ${token}`);
  if (!(options.body instanceof FormData)) headers.set('Content-Type', 'application/json');

  const response = await fetch(`${baseUrl}${path}`, { ...options, headers });

  if (response.status === 401) {
    localStorage.removeItem('entrelares_token');
    localStorage.removeItem('entrelares_user');
    if (typeof window !== 'undefined') window.location.hash = '/login';
  }

  let data = {};
  try {
    data = await response.json();
  } catch {
    data = {};
  }

  if (!response.ok) {
    const error = new Error(data.message || 'Erro ao comunicar com o servidor');
    error.status = response.status;
    error.errors = data.errors || {};
    throw error;
  }

  return data;
}
