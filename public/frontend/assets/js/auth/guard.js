import { getMe } from '../api/auth.js';
import { getToken, clearSession } from './session.js';

export function getSafeRedirectTarget(fallback = 'index.html') {
  const raw = new URLSearchParams(location.search).get('redirect');
  if (!raw || raw.startsWith('http') || raw.startsWith('//') || raw.includes('\\')) {
    return fallback;
  }
  return raw;
}

export function buildLoginUrl(returnTo = location.pathname.split('/').pop() + location.search) {
  const target = returnTo || 'index.html';
  return `login.html?redirect=${encodeURIComponent(target)}`;
}

// Halaman login/register: alihkan jika token masih diterima server.
export async function redirectIfLoggedIn() {
  const token = getToken();
  if (!token) return;
  try {
    await getMe(token);
    location.replace(getSafeRedirectTarget('index.html'));
  } catch (error) {
    if (error.status === 401) clearSession();
  }
}

// Halaman publik dengan pengayaan status login opsional.
export async function getOptionalAuth() {
  const token = getToken();
  if (!token) return null;
  try {
    const { data } = await getMe(token);
    return { token, user: data.user };
  } catch (error) {
    if (error.status === 401) {
      clearSession();
      return null;
    }
    return null;
  }
}

// Halaman privat. Otorisasi sebenarnya tetap dilakukan backend.
export async function requireAuth() {
  const token = getToken();
  if (!token) {
    location.replace(buildLoginUrl());
    return null;
  }
  try {
    const { data } = await getMe(token);
    return { token, user: data.user };
  } catch (error) {
    if (error.status === 401) {
      clearSession();
      location.replace(buildLoginUrl());
      return null;
    }
    throw error;
  }
}
