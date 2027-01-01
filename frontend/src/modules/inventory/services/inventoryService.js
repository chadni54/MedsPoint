import api from '@/services/api';

const url = (id, action) => `/inventory/${id}/${action}`;

export const inventoryService = {
  list: (params) => api.get('/inventory', { params }),
  alerts: () => api.get('/inventory/alerts'),
  get: (id) => api.get(`/inventory/${id}`),
  movements: (id, params) => api.get(url(id, 'movements'), { params }),
  usage: (id, by) => api.get(url(id, 'usage'), { params: { by } }),
  stockIn: (id, payload) => api.post(url(id, 'stock-in'), payload),
  stockOut: (id, payload) => api.post(url(id, 'stock-out'), payload),
  adjust: (id, payload) => api.post(url(id, 'adjustments'), payload),
  correctBatch: (id, batchId, payload) => api.patch(url(id, `batches/${batchId}`), payload),
  saveLevels: (id, payload) => api.put(url(id, 'levels'), payload),
};
