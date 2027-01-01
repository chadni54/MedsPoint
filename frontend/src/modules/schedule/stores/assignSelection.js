import { ref } from 'vue';
import { defineStore } from 'pinia';

/** The deliveries that were selected in a table. In memory only: after a reload staff choose again. */
export const useAssignSelectionStore = defineStore('assignSelection', () => {
  const deliveries = ref([]);
  const returnTo = ref(null);

  function choose(chosen, route) {
    deliveries.value = chosen;
    returnTo.value = route;
  }

  return { deliveries, returnTo, choose };
});
