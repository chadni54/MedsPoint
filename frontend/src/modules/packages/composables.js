import { ref, watch } from 'vue';
import { packageService } from '@/modules/packages/services/packageService';

/** Loads the package of the page. It is called "item", because "package" is a reserved word. */
export function usePackage(id) {
  const item = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await packageService.get(requestedId);
      if (requestedId === id()) item.value = data.data.package;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This package was not found.' : 'The package could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      item.value = null;
      load();
    },
    { immediate: true },
  );

  return { item, loadError, load };
}
