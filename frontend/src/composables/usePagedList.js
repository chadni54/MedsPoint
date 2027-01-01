import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const TYPING_PAUSE = 300;

/**
 * Loads a list that the server filters, and again when a filter changes.
 *
 * @param store a store with filters, page and query()
 * @param search sends the query, and gives the data of the answer
 * @param items the name in messages, such as "Users"
 */
export function usePagedList(store, search, items) {
  // The whole data of the answer, with its meta.
  const found = ref(null);
  const loading = ref(false);
  const loadError = ref('');
  let latestRequest = 0;
  let typingTimer = null;

  async function load() {
    clearTimeout(typingTimer);
    const request = ++latestRequest;
    loading.value = true;
    loadError.value = '';

    try {
      const data = await search(store.query());
      // An older, slower answer must not replace a newer one.
      if (request !== latestRequest) return;
      found.value = data;
      if (store.page > data.meta.last_page) openPage(data.meta.last_page);
    } catch (error) {
      if (request === latestRequest) {
        loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : `${items} could not be loaded. Try again.`;
      }
    } finally {
      if (request === latestRequest) loading.value = false;
    }
  }

  function openPage(page) {
    store.page = page;
    load();
  }

  watch(
    () => store.filters.search,
    () => {
      clearTimeout(typingTimer);
      typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
    },
  );
  watch(
    () => Object.entries(store.filters).filter(([field]) => field !== 'search').map(([, value]) => value).join('|'),
    () => openPage(1),
  );
  onBeforeUnmount(() => clearTimeout(typingTimer));
  onMounted(load);

  return { found, loading, loadError, load, openPage };
}
