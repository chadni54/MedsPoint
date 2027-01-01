import { defineListFilters } from '@/stores/listFilters';

export const useReturnListStore = defineListFilters('returnList', { search: '', rider_id: '', days: '30' });
