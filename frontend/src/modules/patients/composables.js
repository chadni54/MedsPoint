import { ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { patientService } from '@/modules/patients/services/patientService';

/** Loads the patient of the page. A linked record's ID moves on to its main record. */
export function usePatient(id, routeName, param = 'id') {
  const router = useRouter();
  const patient = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await patientService.get(requestedId);
      if (requestedId !== id()) return;
      patient.value = data.data.patient;
      if (patient.value.id !== requestedId) {
        await router.replace({ name: routeName, params: { [param]: patient.value.id }, query: router.currentRoute.value.query });
      }
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This patient was not found.' : 'The patient could not be loaded. Try again.';
    }
  }

  watch(
    id,
    (newId) => {
      if (patient.value?.id === newId) return;
      patient.value = null;
      load();
    },
    { immediate: true },
  );

  return { patient, loadError, load };
}
