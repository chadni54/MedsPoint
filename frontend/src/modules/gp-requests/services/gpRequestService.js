import api from '@/services/api';

const url = (id, action) => `/gp-requests/${id}/${action}`;

export const gpRequestService = {
  search: (filters) => api.post('/gp-requests/search', filters),
  get: (id) => api.get(`/gp-requests/${id}`),
  create: (payload) => api.post('/gp-requests', payload),
  update: (id, payload) => api.patch(`/gp-requests/${id}`, payload),
  send: (id, version) => api.post(url(id, 'send'), { version }),
  markSent: (id, payload) => api.post(url(id, 'mark-sent'), payload),
  sends: (id) => api.get(url(id, 'sends')),
  decide: (id, payload) => api.put(url(id, 'decision'), payload),
  markPatientTold: (id, version) => api.post(url(id, 'patient-told'), { version }),
  copy: (id, allowRepeats) => api.post(url(id, 'copy'), { allow_repeats: allowRepeats }),
};
