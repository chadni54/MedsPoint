import api from '@/services/api';

export const userService = {
  search: (filters) => api.post('/users/search', filters),
  get: (id) => api.get(`/users/${id}`),
  create: (payload) => api.post('/users', payload),
  update: (id, payload) => api.patch(`/users/${id}`, payload),
  deactivate: (id, version) => api.post(`/users/${id}/deactivate`, { version }),
  activate: (id, version) => api.post(`/users/${id}/activate`, { version }),
  invite: (id) => api.post(`/users/${id}/invite`),
  unblock: (id) => api.post(`/users/${id}/unblock`),
};

export const roleService = {
  all: () => api.get('/roles'),
  get: (code) => api.get(`/roles/${code}`),
  save: (code, payload) => api.put(`/roles/${code}`, payload),
};
