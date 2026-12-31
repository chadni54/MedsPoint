import { ref } from 'vue';

/**
 * Shared submit state. `errors` holds messages by field, `message` one for the whole
 * form, and `code` the API's error code.
 */
export function useFormSubmit(action) {
  const errors = ref({});
  const message = ref('');
  const code = ref('');
  const loading = ref(false);

  function clear() {
    errors.value = {};
    message.value = '';
    code.value = '';
  }

  async function submit() {
    if (loading.value) return;

    loading.value = true;
    clear();

    try {
      await action();
    } catch (error) {
      errors.value = error.errors || {};
      code.value = error.code || '';
      if (!error.errors) message.value = error.message || 'Unexpected Error';
    } finally {
      loading.value = false;
    }
  }

  return { errors, message, code, loading, submit, clear };
}
