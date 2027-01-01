import { ref, watch } from 'vue';

/**
 * Loads the record of a page, and again when its ID changes.
 *
 * @param id a function that gives the ID
 * @param get asks the server for that ID, and gives the record
 */
export function useRecord(id, get, name) {
  const record = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const found = await get(requestedId);
      if (requestedId === id()) record.value = found;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? `This ${name} was not found.` : `The ${name} could not be loaded. Try again.`;
    }
  }

  watch(
    id,
    () => {
      record.value = null;
      load();
    },
    { immediate: true },
  );

  return { record, loadError, load };
}
