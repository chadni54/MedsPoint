import { onBeforeUnmount, onMounted } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import { useAuthStore } from '@/modules/authentication/stores/auth';

/** Asks before a form with typed values is left. Call allowLeaving() once it is saved. */
export function useUnsavedChanges(form) {
  const authStore = useAuthStore();
  const initial = JSON.stringify(form);
  let mayLeave = false;

  // After the session ended the login page must open, whatever was typed.
  const hasChanges = () => !mayLeave && authStore.isAuthenticated && JSON.stringify(form) !== initial;

  onBeforeRouteLeave(() => !hasChanges() || window.confirm('You have changes that are not saved. Leave this page?'));

  function warnOnClose(event) {
    if (hasChanges()) event.preventDefault();
  }

  onMounted(() => window.addEventListener('beforeunload', warnOnClose));
  onBeforeUnmount(() => window.removeEventListener('beforeunload', warnOnClose));

  return {
    allowLeaving() {
      mayLeave = true;
    },
  };
}
