import api from '@/services/api';

export const MEDICINE_UNITS = ['tablets', 'capsules', 'sachets', 'inhalers', 'patches', 'suppositories', 'injections', 'packs', 'ml', 'g'];

export const medicineService = {
  all: () => api.get('/medicines'),
  add: (payload) => api.post('/medicines', payload),
  update: (id, payload) => api.patch(`/medicines/${id}`, payload),
  changeStock: (id, quantity, seenQuantity) => api.put(`/medicines/${id}/stock`, { stock_quantity: quantity, seen_quantity: seenQuantity }),
};
