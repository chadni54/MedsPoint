import { ref, watch } from 'vue';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';

/** Loads the delivery request of the page. */
export function useDelivery(id) {
  const delivery = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await deliveryService.get(requestedId);
      if (requestedId === id()) delivery.value = data.data.delivery;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This delivery request was not found.' : 'The delivery request could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      delivery.value = null;
      load();
    },
    { immediate: true },
  );

  return { delivery, loadError, load };
}

/** Loads what staff can choose on the form of a patient. Nothing without a patient ID. */
export function useDeliveryChoices(patientId) {
  const choices = ref(null);
  const choicesError = ref('');

  async function loadChoices() {
    const requestedId = patientId();
    choices.value = null;
    choicesError.value = '';
    if (!requestedId) return;

    try {
      const { data } = await deliveryService.choices(requestedId);
      if (requestedId === patientId()) choices.value = data.data.form;
    } catch (error) {
      if (requestedId !== patientId()) return;
      choicesError.value = error.status === 404 ? 'This patient was not found.' : 'The patient could not be loaded. Try again.';
    }
  }

  watch(patientId, loadChoices, { immediate: true });

  return { choices, choicesError, loadChoices };
}
