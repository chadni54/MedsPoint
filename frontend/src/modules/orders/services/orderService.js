import api from '@/services/api';

const url = (id, action) => `/orders/${id}/${action}`;

export const orderService = {
  search: (filters) => api.post('/orders/search', filters),
  get: (id) => api.get(`/orders/${id}`),
  create: (payload) => api.post('/orders', payload),
  update: (id, payload) => api.patch(`/orders/${id}`, payload),
  // With an order ID, the request of that order is in the list too.
  approvedGpRequests: (patientId, orderId) => api.get(`/orders/approved-gp-requests/${patientId}`, { params: { order_id: orderId } }),
  startDispensing: (id) => api.post(url(id, 'start-dispensing')),
  check: (id, itemId, isChecked) => api.put(url(id, 'checks'), { item_id: itemId, is_checked: isChecked }),
  // The batches that were used: { item_id, batch_id, quantity }.
  finishDispensing: (id, batches) => api.post(url(id, 'finish-dispensing'), { batches }),
  pack: (id) => api.post(url(id, 'pack')),
};
