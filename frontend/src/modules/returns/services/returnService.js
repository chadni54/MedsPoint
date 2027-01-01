import api from '@/services/api';

export const returnService = {
  search: (filters) => api.post('/returns/search', filters),
  get: async (id) => (await api.get(`/returns/${id}`)).data.data.return,
  confirm: (id, payload) => api.post(`/returns/${id}/confirm`, payload),
};
