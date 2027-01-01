import api from '@/services/api';

const url = (id, action) => `/reminders/${id}/${action}`;

export const reminderService = {
  search: (filters) => api.post('/reminders/search', filters),
  get: (id) => api.get(`/reminders/${id}`),
  form: (patientId) => api.get(`/reminders/form/${patientId}`),
  preview: (payload) => api.post('/reminders/preview', payload),
  create: (payload) => api.post('/reminders', payload),
  update: (id, payload) => api.patch(`/reminders/${id}`, payload),
  close: (id, version) => api.post(url(id, 'close'), { version }),
  sendAgain: (id, version) => api.post(url(id, 'send-again'), { version }),
  reply: (id, payload) => api.post(url(id, 'reply'), payload),
  settings: () => api.get('/reminder-settings'),
  saveSettings: (payload) => api.put('/reminder-settings', payload),
};
