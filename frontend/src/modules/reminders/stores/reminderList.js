import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';

const NO_FILTERS = { search: '', gp: '' };

/** In memory only, not in the web address, because a search can hold a name or an NHS number. */
export const useReminderListStore = defineStore('reminderList', () => {
  const filters = reactive({ ...NO_FILTERS });
  const tab = ref('today');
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
    tab.value = 'today';
    page.value = 1;
  }

  /** Another page chooses the tab that opens next, such as Upcoming after a reminder was added. */
  function showTab(name) {
    tab.value = name;
    page.value = 1;
  }

  /** The GP filter holds "surgery:<id>" or "gp:<id>". */
  function query() {
    const [kind, id] = filters.gp.split(':');

    return {
      tab: tab.value,
      search: filters.search.trim() || null,
      gp_surgery_id: kind === 'surgery' ? id : null,
      gp_id: kind === 'gp' ? id : null,
      page: page.value,
    };
  }

  return { filters, tab, page, openFor, clearFilters, showTab, query };
});
