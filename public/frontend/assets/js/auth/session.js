const KEY = 'astronet_auth';

export function clearSession() {
  localStorage.removeItem(KEY);
  sessionStorage.removeItem(KEY);
}

// remember = true: localStorage; false: sessionStorage (per tab).
export function saveSession({ token }, remember = false) {
  clearSession();
  const storage = remember ? localStorage : sessionStorage;
  storage.setItem(KEY, JSON.stringify({
    token: token.access_token,
    // Dihitung dari durasi agar tidak bergantung pada zona waktu server.
    expiresAt: Date.now() + token.expires_in_seconds * 1000,
  }));
}

export function getToken() {
  const raw = sessionStorage.getItem(KEY) ?? localStorage.getItem(KEY);
  if (!raw) return null;
  try {
    const { token, expiresAt } = JSON.parse(raw);
    if (token && Date.now() < expiresAt) return token;
  } catch { /* data rusak: hapus di bawah */ }
  clearSession();
  return null;
}
