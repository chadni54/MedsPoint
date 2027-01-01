import { ref, watch } from 'vue';
import { riderService } from '@/modules/riders/services/riderService';

/** Loads the rider of the page. */
export function useRider(id) {
  const rider = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await riderService.get(requestedId);
      if (requestedId === id()) rider.value = data.data.rider;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This rider was not found.' : 'The rider could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      rider.value = null;
      load();
    },
    { immediate: true },
  );

  return { rider, loadError, load };
}
