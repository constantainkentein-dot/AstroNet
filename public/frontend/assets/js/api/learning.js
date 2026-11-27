import { apiRequest } from './client.js';

export const getTopics = (token = null) => apiRequest('/topics', { token });

export const getMaterials = ({ topic, type, q } = {}, token = null) => {
  const params = new URLSearchParams();
  if (topic) params.set('topic', topic);
  if (type) params.set('type', type);
  if (q) params.set('q', q);
  const qs = params.toString();
  return apiRequest(`/materials${qs ? `?${qs}` : ''}`, { token });
};

export const getMaterialDetail = (slug, token = null) =>
  apiRequest(`/materials/${encodeURIComponent(slug)}`, { token });

export const updateMaterialProgress = (slug, body, token) =>
  apiRequest(`/materials/${encodeURIComponent(slug)}/progress`, {
    method: 'POST',
    body,
    token,
  });

export const getOverallProgress = (token) => apiRequest('/progress', { token });
