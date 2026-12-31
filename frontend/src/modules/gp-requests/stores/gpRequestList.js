import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';

const NO_FILTERS = { search: '', gp: '', source: '', days: '30' };

/** In memory only, not in the web address, because a search can hold a patient's name. */
export const useGpRequestListStore = defineStore('gpRequestList', () => {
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

  /** The GP filter holds "surgery:<id>" or "gp:<id>". */
  function query() {
    const [kind, id] = filters.gp.split(':');

    return {
      status: tab.value || null,
      search: filters.search.trim() || null,
      gp_surgery_id: kind === 'surgery' ? id : null,
      gp_id: kind === 'gp' ? id : null,
      source: filters.source || null,
      days: filters.days ? Number(filters.days) : null,
      page: page.value,
    };
  }

  return { filters, tab, page, openFor, clearFilters, query };
});
