// Folder "frontend" diasumsikan berada tepat di bawah root project Astronet.
// http://astronet.test/frontend/        -> http://astronet.test/api/v1
// http://localhost/astronet/frontend/   -> http://localhost/astronet/api/v1
// Jika struktur backend berbeda, ganti dengan URL API yang benar.
export const API_BASE_URL = new URL('../../../api/v1', import.meta.url).href;
export const REQUEST_TIMEOUT_MS = 15000;
