import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { reminderService } from '@/modules/reminders/services/reminderService';

const TYPING_PAUSE = 300;

/** Loads the reminder of the page. */
export function useReminder(id) {
  const reminder = ref(null);
  const loadError = ref('');

  async function load() {
    const requestedId = id();
    loadError.value = '';
    try {
      const { data } = await reminderService.get(requestedId);
      if (requestedId === id()) reminder.value = data.data.reminder;
    } catch (error) {
      if (requestedId !== id()) return;
      loadError.value = error.status === 404 ? 'This reminder was not found.' : 'The reminder could not be loaded. Try again.';
    }
  }

  watch(
    id,
    () => {
      reminder.value = null;
      load();
    },
    { immediate: true },
  );

  return { reminder, loadError, load };
}

/**
 * Asks the server for the send dates while staff type, so that the dates are worked out in one
 * place only. `input` returns what to send, or null when there is nothing to work out yet.
 */
export function useReminderPreview(input) {
  const preview = ref(null);
  // Messages by field, as for a form.
  const errors = ref({});
  const message = ref('');
  let latestRequest = 0;
  let timer = null;

  async function load(payload) {
    const request = ++latestRequest;
    if (!payload) {
      preview.value = null;
      errors.value = {};
      message.value = '';
      return;
    }

    try {
      const { data } = await reminderService.preview(payload);
      // An older, slower answer must not replace a newer one.
      if (request !== latestRequest) return;
      preview.value = data.data;
      errors.value = {};
      message.value = '';
    } catch (error) {
      if (request !== latestRequest) return;
      preview.value = null;
      errors.value = error.status === 422 ? (error.errors ?? {}) : {};
      message.value = error.status === 422 ? '' : error.status === 409 ? error.message : 'The dates could not be worked out.';
    }
  }

  watch(
    () => JSON.stringify(input()),
    (json) => {
      clearTimeout(timer);
      timer = setTimeout(() => load(JSON.parse(json)), TYPING_PAUSE);
    },
    { immediate: true },
  );
  onBeforeUnmount(() => clearTimeout(timer));

  return { preview, errors, message };
}

/**
 * The problems of a reminder form in one object: those found while typing, a reminder that does
 * not fit the supply, and those of the last save.
 */
export function useReminderErrors(previewErrors, submitErrors, preview) {
  const errors = computed(() => ({
    ...previewErrors.value,
    ...Object.fromEntries((preview.value?.unused_times ?? []).map((index) => [`times.${index}.days_before`, ['Enter a number smaller than the days of supply']])),
    ...submitErrors.value,
  }));

  return { errors, hasErrors: computed(() => Object.keys(errors.value).length > 0) };
}
