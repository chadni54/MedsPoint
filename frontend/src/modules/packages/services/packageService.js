import api from '@/services/api';

export const packageService = {
  search: (filters) => api.post('/packages/search', filters),
  get: (id) => api.get(`/packages/${id}`),
  // The medicines that must go into the package of this order.
  form: (orderId) => api.get(`/packages/form/${orderId}`),
  create: (payload) => api.post('/packages', payload),
  changeBarcode: (id, barcode) => api.put(`/packages/${id}/barcode`, { barcode }),
};
