import { onBeforeUnmount, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';

/** Loads the request of the page. */
export function useGpRequest(id) {
  const gpRequest = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await gpRequestService.get(requestedId);
      if (requestedId === id()) gpRequest.value = data.data.gp_request;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This GP request was not found.' : 'The GP request could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      gpRequest.value = null;
      load();
    },
    { immediate: true },
  );

  return { gpRequest, loadError, load };
}

/** Calls `action` again and again while `isActive` is true, one call at a time. */
export function usePolling(isActive, action, milliseconds) {
  let timer = null;
  let isLeft = false;

  function schedule() {
    clearTimeout(timer);
    if (isActive() && !isLeft) {
      timer = setTimeout(async () => {
        await action();
        schedule();
      }, milliseconds);
    }
  }

  watch(isActive, schedule, { immediate: true });
  onBeforeUnmount(() => {
    isLeft = true;
    clearTimeout(timer);
  });
}

/** After sending or a decision, staff continue in the patient record (screens 30 and 32). */
export function useOpenPatientRequests() {
  const router = useRouter();
  return (patientId) => router.push({ name: 'patient', params: { id: patientId }, query: { tab: 'gp-requests' } });
}
