import { ref, watch } from 'vue';
import { orderService } from '@/modules/orders/services/orderService';

/** Loads the order of the page. */
export function useOrder(id) {
  const order = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await orderService.get(requestedId);
      if (requestedId === id()) order.value = data.data.order;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This order was not found.' : 'The order could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      order.value = null;
      load();
    },
    { immediate: true },
  );

  return { order, loadError, load };
}
