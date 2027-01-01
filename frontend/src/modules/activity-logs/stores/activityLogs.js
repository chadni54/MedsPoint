import { defineListFilters } from '@/stores/listFilters';

export const useActivityLogsStore = defineListFilters('activityLogs', { search: '', user_id: '', module: '', action: '', days: '7' });
