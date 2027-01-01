import api from '@/services/api';

/** GP surgeries are in gpSurgeryService, because patients and GP requests use them too. */
export const settingsService = {
  messages: () => api.get('/settings/patient-messages'),
  saveMessages: (payload) => api.put('/settings/patient-messages', payload),
};
