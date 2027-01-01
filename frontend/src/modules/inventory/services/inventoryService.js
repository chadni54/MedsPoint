import api from '@/services/api';

const url = (id, action) => `/inventory/${id}/${action}`;

export const inventoryService = {
  list: (params) => api.get('/inventory', { params }),
  forecast: (params) => api.get('/inventory/forecast', { params }),
  alerts: () => api.get('/inventory/alerts'),
  settings: () => api.get('/inventory/settings'),
  saveSettings: (payload) => api.put('/inventory/settings', payload),
  /** Gives { medicine, safety_buffer_percent }. */
  get: async (id) => (await api.get(`/inventory/${id}`)).data.data,
  movements: (id, params) => api.get(url(id, 'movements'), { params }),
  patientsDue: (id, params) => api.get(url(id, 'patients-due'), { params }),
  stockIn: (id, payload) => api.post(url(id, 'stock-in'), payload),
  stockOut: (id, payload) => api.post(url(id, 'stock-out'), payload),
  correct: (id, payload) => api.post(url(id, 'adjustments'), payload),
  correctBatch: (id, batchId, payload) => api.patch(url(id, `batches/${batchId}`), payload),
};
