import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';

const NO_FILTERS = { search: '', status: '', type: '', period: '' };

/** In memory only, not in the web address, because a search can hold a patient's name. */
export const useDeliveryListStore = defineStore('deliveryList', () => {
  const filters = reactive({ ...NO_FILTERS });
  // An empty tab is "All".
  const tab = ref('');
  const page = ref(1);
  let ownerId = null;

  function clearFilters() {
    Object.assign(filters, NO_FILTERS);
  }

  /** The next person to sign in on this computer starts with an empty search. */
  function openFor(userId) {
    if (ownerId === userId) return;

    ownerId = userId;
    clearFilters();
    tab.value = '';
    page.value = 1;
  }

  const hasFilters = () => Object.values(filters).some((value) => value.trim() !== '');

  function query() {
    return {
      search: filters.search.trim() || null,
      tab: tab.value || null,
      // Only All has the status filter.
      status: tab.value ? null : filters.status || null,
      type: filters.type || null,
      period: filters.period || null,
      page: page.value,
    };
  }

  return { filters, tab, page, openFor, clearFilters, hasFilters, query };
});
