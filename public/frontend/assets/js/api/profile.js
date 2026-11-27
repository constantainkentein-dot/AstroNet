import { apiRequest } from './client.js';

export const getProfile = (token) => apiRequest('/profile', { token });

export const updateProfile = (body, token) =>
  apiRequest('/profile', { method: 'PUT', body, token });

export const changePassword = (body, token) =>
  apiRequest('/profile/change-password', { method: 'POST', body, token });
