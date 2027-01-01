import api from '@/services/api';

export const activityLogService = {
  search: (filters) => api.post('/activity-logs/search', filters),
  filters: () => api.get('/activity-logs/filters'),
  get: (id) => api.get(`/activity-logs/${id}`),
};
