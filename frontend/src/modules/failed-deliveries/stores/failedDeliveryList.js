import { defineListFilters } from '@/stores/listFilters';

export const useFailedDeliveryListStore = defineListFilters('failedDeliveryList', { search: '', rider_id: '', reason: '', days: '30' });
