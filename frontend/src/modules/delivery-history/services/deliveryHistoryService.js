import api from '@/services/api';

export const deliveryHistoryService = {
  search: (filters) => api.post('/delivery-history/search', filters),
  get: async (id) => (await api.get(`/delivery-history/${id}`)).data.data.delivery,
};
