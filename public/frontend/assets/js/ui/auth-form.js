import { saveSession } from '../auth/session.js';
import { redirectIfLoggedIn, getSafeRedirectTarget } from '../auth/guard.js';
import * as ui from './form.js';

// Alur bersama untuk Login dan Register.
export function initAuthForm({ getValues, validate, submit }) {
  const form = document.getElementById('auth-form');
  const button = form.querySelector('[type="submit"]');
  ui.initPasswordToggles();
  redirectIfLoggedIn();

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (button.disabled) return;
    ui.clearErrors(form);

    const values = getValues(form.elements);
    const errors = validate(values);
    if (Object.keys(errors).length) {
      ui.showFieldErrors(form, errors);
      return;
    }

    ui.setLoading(button, true);
    try {
      const { data } = await submit(values);
      saveSession(data, form.elements.remember?.checked);
      location.replace(getSafeRedirectTarget('index.html'));
    } catch (error) {
      const unmatched = ui.showFieldErrors(form, error.errors || {});
      const message = error.status === 429
        ? `${error.message} Tunggu beberapa menit sebelum mencoba lagi.`
        : error.message || 'Terjadi kesalahan. Coba lagi.';
      ui.showAlert([message, ...unmatched].join(' '));
      ui.setLoading(button, false);
    }
  });
}
