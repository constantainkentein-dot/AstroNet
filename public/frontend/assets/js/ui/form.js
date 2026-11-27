// Memakai textContent agar pesan dari server tidak dieksekusi sebagai HTML.
export function showAlert(message) {
  const box = document.getElementById('alert');
  box.textContent = message;
  box.hidden = !message;
}

export function clearErrors(form) {
  showAlert('');
  form.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; });
  form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));
}

// Mengembalikan daftar pesan yang tidak punya input pasangan.
export function showFieldErrors(form, errors) {
  const unmatched = [];
  let first;
  for (const [field, messages] of Object.entries(errors)) {
    const text = [].concat(messages).join(' ');
    const target = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
    if (!target) { unmatched.push(text); continue; }
    target.textContent = text;
    const input = form.elements.namedItem(field);
    input?.setAttribute('aria-invalid', 'true');
    first ??= input;
  }
  first?.focus();
  return unmatched;
}

export function setLoading(button, loading, label = 'Memproses...') {
  button.dataset.label ??= button.textContent;
  button.disabled = loading;
  button.textContent = loading ? label : button.dataset.label;
}

export function initPasswordToggles() {
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = document.getElementById(button.dataset.togglePassword);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Sembunyikan' : 'Lihat';
      button.setAttribute('aria-pressed', String(show));
    });
  });
}
