import { register } from '../api/auth.js';
import { validateRegister } from '../utils/validators.js';
import { initAuthForm } from '../ui/auth-form.js';

initAuthForm({
  getValues: (f) => ({
    username: f.username.value.trim(),
    email: f.email.value.trim(),
    password: f.password.value,
    confirm_password: f.confirm_password.value,
  }),
  validate: validateRegister,
  submit: register,
});
