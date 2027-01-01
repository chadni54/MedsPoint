import { ref } from 'vue';
import { defineStore } from 'pinia';
import { inventoryService } from '@/modules/inventory/services/inventoryService';

/** How many medicines are low or have expired stock, for the sidebar. */
export const useStockAlertsStore = defineStore('stockAlerts', () => {
  const count = ref(0);

  async function refresh() {
    try {
      count.value = (await inventoryService.alerts()).data.data.count;
    } catch {
      // The number is extra help. The page itself shows what went wrong.
      count.value = 0;
    }
  }

  return { count, refresh };
});
