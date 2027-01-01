import api from '@/services/api';

export const MEDICINE_UNITS = ['tablets', 'capsules', 'sachets', 'inhalers', 'patches', 'suppositories', 'injections', 'packs', 'ml', 'g'];

export const medicineService = {
  all: () => api.get('/medicines'),
  get: async (id) => (await api.get(`/medicines/${id}`)).data.data.medicine,
  add: (payload) => api.post('/medicines', payload),
  update: (id, payload) => api.patch(`/medicines/${id}`, payload),
};
