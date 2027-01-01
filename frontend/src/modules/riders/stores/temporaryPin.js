import { shallowRef } from 'vue';
import { defineStore } from 'pinia';

/**
 * Carries a new PIN from a form to the page of the rider, which clears it when it is left. Never
 * put it in the web address, in storage or in a flash message.
 */
export const useTemporaryPinStore = defineStore('temporaryPin', () => {
  // { riderId, pin, isNewRider }
  const current = shallowRef(null);

  function keep(riderId, pin, isNewRider = false) {
    current.value = pin ? { riderId, pin, isNewRider } : null;
  }

  function clear() {
    current.value = null;
  }

  return { current, keep, clear };
});
