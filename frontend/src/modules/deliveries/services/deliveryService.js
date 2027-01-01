import api from '@/services/api';

export const deliveryService = {
  search: (filters) => api.post('/deliveries/search', filters),
  get: (id) => api.get(`/deliveries/${id}`),
  // The addresses, orders and dates that staff can choose for this patient.
  choices: (patientId) => api.get(`/deliveries/form/${patientId}`),
  create: (payload) => api.post('/deliveries', payload),
  update: (id, payload) => api.patch(`/deliveries/${id}`, payload),
  cancel: (id, payload) => api.post(`/deliveries/${id}/cancel`, payload),
};
