import api from '@/services/api';

export const authService = {
  login: (payload) => api.post('/auth/login', payload),
  me: () => api.get('/auth/me'),
  updateProfile: (payload) => api.patch('/auth/me', payload),
  changePassword: (payload) => api.post('/auth/change-password', payload),
  logout: () => api.post('/auth/logout'),
  requestResetLink: (email) => api.post('/auth/forgot-password', { email }),
  checkResetLink: (token) => api.post('/auth/reset-password/check', { token }),
  checkInvite: (token) => api.post('/auth/invite/check', { token }),
  acceptInvite: (payload) => api.post('/auth/invite', payload),
  resetPassword: (payload) => api.post('/auth/reset-password', payload),
};
