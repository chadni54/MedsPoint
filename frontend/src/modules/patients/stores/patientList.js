import { reactive, ref } from 'vue';
import { defineStore } from 'pinia';

const NO_FILTERS = { search: '', prescription_type: '', gp: '', status: '' };

/**
 * Keeps the search and filters while staff open a record and come back. They are only in
 * memory, not in the web address, because a search can hold an NHS number.
 */
export const usePatientListStore = defineStore('patientList', () => {
  const filters = reactive({ ...NO_FILTERS });
  const page = ref(1);
  let ownerId = null;

  /** The next person to sign in on this computer starts with an empty search. */
  function openFor(userId) {
    if (ownerId === userId) return;

    ownerId = userId;
    Object.assign(filters, NO_FILTERS);
    page.value = 1;
  }

  /** The filters as the API reads them. The GP filter holds "surgery:<id>" or "gp:<id>". */
  function query() {
    const [kind, id] = filters.gp.split(':');

    return {
      search: filters.search.trim() || null,
      prescription_type: filters.prescription_type || null,
      gp_surgery_id: kind === 'surgery' ? id : null,
      gp_id: kind === 'gp' ? id : null,
      status: filters.status || null,
    };
  }

  return { filters, page, openFor, query };
});
