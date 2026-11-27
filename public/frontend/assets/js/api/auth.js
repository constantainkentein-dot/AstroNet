import { apiRequest } from './client.js';

export const login = (body) => apiRequest('/auth/login', { method: 'POST', body });
export const register = (body) => apiRequest('/auth/register', { method: 'POST', body });
export const getMe = (token) => apiRequest('/auth/me', { token });
export const logout = (token) => apiRequest('/auth/logout', { method: 'POST', token });

export const forgotPassword = (body) => apiRequest('/auth/forgot-password', { method: 'POST', body });
export const requestVerificationCode = (body) =>
  apiRequest('/auth/request-verification-code', { method: 'POST', body });
export const verifyCode = (body) => apiRequest('/auth/verify-code', { method: 'POST', body });
export const resetPassword = (body) => apiRequest('/auth/reset-password', { method: 'POST', body });
