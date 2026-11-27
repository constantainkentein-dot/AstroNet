const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const USERNAME = /^[a-zA-Z0-9][a-zA-Z0-9._-]{2,29}$/;

export function validateLogin({ identifier, password }) {
  const errors = {};
  if (!identifier) errors.identifier = 'Username atau email wajib diisi.';
  if (!password) errors.password = 'Password wajib diisi.';
  return errors;
}

export function validateRegister(v) {
  const errors = {};
  if (!USERNAME.test(v.username)) {
    errors.username = '3–30 karakter (huruf, angka, . _ -), diawali huruf atau angka.';
  }
  if (!EMAIL.test(v.email) || v.email.length > 150) {
    errors.email = 'Masukkan email yang valid (maks. 150 karakter).';
  }
  if (v.full_name && (v.full_name.length < 2 || v.full_name.length > 100)) {
    errors.full_name = 'Nama lengkap harus 2–100 karakter.';
  }
  if (v.password.length < 8 || v.password.length > 128 ||
      !/[a-zA-Z]/.test(v.password) || !/\d/.test(v.password)) {
    errors.password = '8–128 karakter, minimal 1 huruf dan 1 angka.';
  }
  if (!v.confirm_password || v.confirm_password !== v.password) {
    errors.confirm_password = 'Konfirmasi password tidak sama.';
  }
  return errors;
}
