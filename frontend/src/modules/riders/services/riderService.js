import api from '@/services/api';

// Adding, editing, activating and resetting can answer with temporary_pin. It is never sent again.
export const riderService = {
  search: (filters) => api.post('/riders/search', filters),
  get: (id) => api.get(`/riders/${id}`),
  deliveries: (id, params) => api.get(`/riders/${id}/deliveries`, { params }),
  create: (payload) => api.post('/riders', payload),
  update: (id, payload) => api.patch(`/riders/${id}`, payload),
  deactivate: (id, version) => api.post(`/riders/${id}/deactivate`, { version }),
  activate: (id, version) => api.post(`/riders/${id}/activate`, { version }),
  resetPin: (id) => api.post(`/riders/${id}/reset-pin`),
};
