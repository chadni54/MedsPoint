import { defineListFilters } from '@/stores/listFilters';

export const useDeliveryHistoryListStore = defineListFilters('deliveryHistoryList', { search: '', rider_id: '', status: '', type: '', days: '30' });
