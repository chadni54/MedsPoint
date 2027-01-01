import { computed, ref, watch } from 'vue';

/** The checkboxes of a table with deliveries. Other rows, such as another page, clear the choice. */
export function useSelection(deliveries) {
  const ids = ref([]);

  // The server refuses a date that has passed.
  const canSelect = (delivery) => delivery.status === 'scheduled' && !delivery.has_passed;
  const selectable = computed(() => deliveries.value.filter(canSelect));
  const chosen = computed(() => selectable.value.filter(({ id }) => ids.value.includes(id)));
  const hasAll = computed(() => selectable.value.length > 0 && chosen.value.length === selectable.value.length);

  const has = ({ id }) => ids.value.includes(id);
  const clear = () => (ids.value = []);

  function toggle(delivery) {
    ids.value = has(delivery) ? ids.value.filter((id) => id !== delivery.id) : [...ids.value, delivery.id];
  }

  function toggleAll() {
    ids.value = hasAll.value ? [] : selectable.value.map(({ id }) => id);
  }

  watch(deliveries, clear);

  return { canSelect, selectable, chosen, hasAll, has, toggle, toggleAll, clear };
}
