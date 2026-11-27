import { apiRequest } from './client.js';

export const getQuizzes = ({ topic } = {}, token = null) => {
  const qs = topic ? `?topic=${encodeURIComponent(topic)}` : '';
  return apiRequest(`/quizzes${qs}`, { token });
};

export const getQuizDetail = (slug, { includeQuestions = false } = {}, token = null) =>
  apiRequest(
    `/quizzes/${encodeURIComponent(slug)}?include_questions=${includeQuestions ? 'true' : 'false'}`,
    { token },
  );

export const startQuizAttempt = (slug, token) =>
  apiRequest(`/quizzes/${encodeURIComponent(slug)}/start`, { method: 'POST', token });

export const saveQuizAnswer = (attemptId, body, token) =>
  apiRequest(`/quiz-attempts/${encodeURIComponent(attemptId)}/answer`, {
    method: 'POST',
    body,
    token,
  });

export const submitQuizAttempt = (attemptId, body = undefined, token) =>
  apiRequest(`/quiz-attempts/${encodeURIComponent(attemptId)}/submit`, {
    method: 'POST',
    body,
    token,
  });

export const getQuizAttemptResult = (attemptId, token) =>
  apiRequest(`/quiz-attempts/${encodeURIComponent(attemptId)}/result`, { token });

export const getQuizHistory = ({ limit = 20, quiz } = {}, token) => {
  const params = new URLSearchParams();
  if (limit) params.set('limit', String(limit));
  if (quiz) params.set('quiz', quiz);
  return apiRequest(`/quiz-history?${params.toString()}`, { token });
};
