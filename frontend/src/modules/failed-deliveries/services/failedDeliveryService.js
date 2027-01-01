import api from '@/services/api';

export const failedDeliveryService = {
  search: (filters) => api.post('/failed-deliveries/search', filters),
  get: async (id) => (await api.get(`/failed-deliveries/${id}`)).data.data.failure,
  // The deliveries that are out with a rider.
  choices: async () => (await api.get('/failed-deliveries/form')).data.data.deliveries,
  record: (payload) => api.post('/failed-deliveries', payload),
  reschedule: (id, payload) => api.post(`/failed-deliveries/${id}/reschedule`, payload),
  startReturn: (id, version) => api.post(`/failed-deliveries/${id}/return`, { version }),
};
