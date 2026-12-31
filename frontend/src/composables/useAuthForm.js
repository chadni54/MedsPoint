import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';

/** Shared submit, error and redirect handling for the login and register pages. */
export function useAuthForm(fields, submitAction) {
  const router = useRouter();
  const route = useRoute();
  const form = reactive({ ...fields });
  const errors = ref({});
  const message = ref('');
  const loading = ref(false);

  async function submit() {
    loading.value = true;
    errors.value = {};
    message.value = '';

    try {
      await submitAction(form);
      const target = route.query.redirect;
      // Only follow paths inside this site.
      const isLocal = typeof target === 'string' && /^\/(?![/\\])/.test(target);
      await router.push(isLocal ? target : { name: 'account' });
    } catch (error) {
      errors.value = error.errors || {};
      if (!error.errors) message.value = error.message || 'Unexpected Error';
    } finally {
      loading.value = false;
    }
  }

  return { form, errors, message, loading, submit };
}
