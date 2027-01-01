import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';

/**
 * The filters, tab and page of one list. In memory only, not in the web address, because a search
 * can hold a patient's name. An empty filter and an empty tab mean "All".
 */
export const defineListFilters = (name, defaults) =>
  defineStore(name, () => {
    const filters = reactive({ ...defaults });
    const tab = ref('');
    const page = ref(1);
    let ownerId = null;

    function clearFilters() {
      Object.assign(filters, defaults);
    }

    /** The next person to sign in on this computer starts with an empty search. */
    function openFor(userId) {
      if (ownerId === userId) return;

      ownerId = userId;
      clearFilters();
      tab.value = '';
      page.value = 1;
    }

    const hasFilters = () => Object.entries(filters).some(([field, value]) => value.trim() !== defaults[field]);

    function query() {
      const sent = Object.fromEntries(Object.entries(filters).map(([field, value]) => [field, value.trim() || null]));
      return { ...sent, days: filters.days ? Number(filters.days) : null, ...(tab.value && { tab: tab.value }), page: page.value };
    }

    return { filters, tab, page, openFor, clearFilters, hasFilters, query };
  });
