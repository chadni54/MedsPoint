import api from '@/services/api';

export const scheduleService = {
  // Without a date, it is today.
  day: (params) => api.get('/schedule', { params }),
  riders: (date) => api.get('/schedule/riders', { params: { date } }),
  assign: (payload) => api.post('/schedule/assignments', payload),
  reassign: (id, payload) => api.post(`/schedule/deliveries/${id}/reassign`, payload),
  changeDate: (id, payload) => api.post(`/schedule/deliveries/${id}/change-date`, payload),
};
