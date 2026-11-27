import { forgotPassword, requestVerificationCode, verifyCode, resetPassword } from '../api/auth.js';
import { redirectIfLoggedIn } from '../auth/guard.js';
import { showAlert, clearErrors, showFieldErrors, setLoading } from '../ui/form.js';

redirectIfLoggedIn();

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const state = {
  email: '',
  resetToken: '',
  timerId: null,
  secondsLeft: 0,
};

const panel = document.getElementById('panel');
const brand = document.getElementById('brand');
const steps = {
  email: document.getElementById('step-email'),
  otp: document.getElementById('step-otp'),
  reset: document.getElementById('step-reset'),
  success: document.getElementById('step-success'),
};

function goToStep(name) {
  showAlert('');
  Object.entries(steps).forEach(([key, el]) => {
    el.hidden = key !== name;
  });
  const isSuccess = name === 'success';
  brand.hidden = isSuccess;
  panel.classList.toggle('panel--bare', isSuccess);
}

// Step 1: Forgot Password (Email)
const formEmail = document.getElementById('form-email');
formEmail.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearErrors(formEmail);
  const email = formEmail.email.value.trim();
  if (!EMAIL_RE.test(email) || email.length > 150) {
    showFieldErrors(formEmail, { email: 'Masukkan alamat email yang valid.' });
    return;
  }

  const btn = formEmail.querySelector('[type="submit"]');
  setLoading(btn, true, 'Mengirim...');
  try {
    const { data } = await forgotPassword({ email });
    state.email = email;
    document.getElementById('masked-email').textContent = data?.email_masked || email;
    goToStep('otp');
    startResendTimer(60);
    otpBoxes[0].focus();
  } catch (error) {
    const unmatched = showFieldErrors(formEmail, error.errors || {});
    showAlert([error.message, ...unmatched].filter(Boolean).join(' '));
  } finally {
    setLoading(btn, false);
  }
});

// Step 2: 6-digit OTP boxes + Resend timer
const otpBoxes = Array.from(document.querySelectorAll('.otp-box'));
const resendBtn = document.getElementById('resend-btn');
const formOtp = document.getElementById('form-otp');

function startResendTimer(seconds) {
  clearInterval(state.timerId);
  state.secondsLeft = seconds;
  const update = () => {
    if (state.secondsLeft <= 0) {
      clearInterval(state.timerId);
      resendBtn.disabled = false;
      resendBtn.textContent = 'Resend Code';
      return;
    }
    resendBtn.disabled = true;
    const mm = String(Math.floor(state.secondsLeft / 60)).padStart(2, '0');
    const ss = String(state.secondsLeft % 60).padStart(2, '0');
    resendBtn.textContent = `Resend Code (${mm}:${ss})`;
  };
  update();
  state.timerId = setInterval(() => {
    state.secondsLeft -= 1;
    update();
  }, 1000);
}

otpBoxes.forEach((box, idx) => {
  box.addEventListener('input', () => {
    const digits = box.value.replace(/\D/g, '');
    box.value = digits.slice(-1);
    if (box.value && idx < otpBoxes.length - 1) {
      otpBoxes[idx + 1].focus();
    }
  });
  box.addEventListener('keydown', (event) => {
    if (event.key === 'Backspace' && !box.value && idx > 0) {
      otpBoxes[idx - 1].focus();
    }
  });
  box.addEventListener('paste', (event) => {
    const pasted = (event.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
    if (!pasted) return;
    event.preventDefault();
    pasted.split('').forEach((char, i) => {
      if (otpBoxes[i]) otpBoxes[i].value = char;
    });
    const nextIdx = Math.min(pasted.length, otpBoxes.length - 1);
    otpBoxes[nextIdx].focus();
  });
});

resendBtn.addEventListener('click', async () => {
  if (resendBtn.disabled || !state.email) return;
  showAlert('');
  resendBtn.disabled = true;
  resendBtn.textContent = 'Mengirim ulang...';
  try {
    await requestVerificationCode({ email: state.email, purpose: 'password_reset' });
    otpBoxes.forEach((b) => { b.value = ''; });
    otpBoxes[0].focus();
    startResendTimer(60);
  } catch (error) {
    showAlert(error.message || 'Gagal mengirim ulang kode.');
    resendBtn.disabled = false;
    resendBtn.textContent = 'Resend Code';
  }
});

formOtp.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearErrors(formOtp);
  const code = otpBoxes.map((b) => b.value.trim()).join('');
  if (!/^\d{6}$/.test(code)) {
    document.getElementById('code-error').textContent = 'Masukkan 6 digit kode verifikasi.';
    return;
  }

  const btn = formOtp.querySelector('[type="submit"]');
  setLoading(btn, true, 'Memverifikasi...');
  try {
    const { data } = await verifyCode({
      email: state.email,
      code,
      purpose: 'password_reset',
    });
    state.resetToken = data.reset_token;
    clearInterval(state.timerId);
    goToStep('reset');
    document.getElementById('new_password').focus();
  } catch (error) {
    const unmatched = showFieldErrors(formOtp, error.errors || {});
    showAlert([error.message, ...unmatched].filter(Boolean).join(' '));
  } finally {
    setLoading(btn, false);
  }
});

// Step 3: Reset Password
const formReset = document.getElementById('form-reset');
formReset.addEventListener('submit', async (event) => {
  event.preventDefault();
  clearErrors(formReset);
  const newPassword = formReset.new_password.value;
  const confirmPassword = formReset.confirm_password.value;
  const errors = {};

  if (newPassword.length < 8 || newPassword.length > 128 || !/[a-zA-Z]/.test(newPassword) || !/\d/.test(newPassword)) {
    errors.new_password = '8–128 karakter, minimal 1 huruf dan 1 angka.';
  }
  if (!confirmPassword || confirmPassword !== newPassword) {
    errors.confirm_password = 'Konfirmasi password tidak sama.';
  }
  if (Object.keys(errors).length) {
    showFieldErrors(formReset, errors);
    return;
  }

  const btn = formReset.querySelector('[type="submit"]');
  setLoading(btn, true, 'Menyimpan...');
  try {
    await resetPassword({
      email: state.email,
      reset_token: state.resetToken,
      new_password: newPassword,
      confirm_password: confirmPassword,
    });
    goToStep('success');
  } catch (error) {
    const unmatched = showFieldErrors(formReset, error.errors || {});
    showAlert([error.message, ...unmatched].filter(Boolean).join(' '));
  } finally {
    setLoading(btn, false);
  }
});
