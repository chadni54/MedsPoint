import api from '@/services/api';

export const authService = {
  login: (payload) => api.post('/auth/login', payload),
  me: () => api.get('/auth/me'),
  logout: () => api.post('/auth/logout'),
  requestResetLink: (email) => api.post('/auth/forgot-password', { email }),
  checkResetLink: (token) => api.post('/auth/reset-password/check', { token }),
  resetPassword: (payload) => api.post('/auth/reset-password', payload),
};
