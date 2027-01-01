import api from '@/services/api';

export const deliveryListService = {
  search: (filters) => api.post('/delivery-lists/search', filters),
  get: (id) => api.get(`/delivery-lists/${id}`),
  // The requests that can be added to a list of this type and date.
  choices: (type, date) => api.get('/delivery-lists/choices', { params: { type, date } }),
  create: (payload) => api.post('/delivery-lists', payload),
  add: (id, deliveryIds) => api.post(`/delivery-lists/${id}/deliveries`, { delivery_ids: deliveryIds }),
  remove: (id, deliveryId) => api.delete(`/delivery-lists/${id}/deliveries/${deliveryId}`),
};
