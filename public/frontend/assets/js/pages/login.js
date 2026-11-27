import { login } from '../api/auth.js';
import { validateLogin } from '../utils/validators.js';
import { initAuthForm } from '../ui/auth-form.js';

initAuthForm({
  getValues: (f) => ({ identifier: f.identifier.value.trim(), password: f.password.value }),
  validate: validateLogin,
  submit: login,
});

document.getElementById('forgot').addEventListener('click', () => {
  location.href = 'forgot-password.html';
});
