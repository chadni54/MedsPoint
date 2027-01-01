<template>
  <SettingsHeader open="message-settings">
    <button v-if="settings" type="button" class="btn-primary" :disabled="loading" @click="save">{{ loading ? 'Saving…' : 'Save settings' }}</button>
  </SettingsHeader>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!settings" role="status" class="mt-6 text-slate-600">Loading settings…</p>
  <template v-else>
    <ErrorBox v-if="message" class="mt-5">
      {{ message }}
      <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="load">Reload</button>
    </ErrorBox>
    <WarningBox v-if="!settings.is_email_set_up" class="mt-5" title="Emails to patients are not sent yet">
      The mailbox for reminders is not set up on the server. Until then, no email goes to patients.
    </WarningBox>
    <div class="card mt-5 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Message to the patient</th><th scope="col">When it is sent</th><th scope="col">Email</th></tr>
        </thead>
        <tbody>
          <tr v-for="item in settings.messages" :key="item.code">
            <td class="font-medium">{{ item.name }}</td>
            <td>{{ item.sent_when }}</td>
            <td><input v-model="byEmail[item.code]" type="checkbox" class="h-4.5 w-4.5 accent-brand-600" :aria-label="`${item.name} by email`" /></td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="mt-4 text-sm text-slate-600">
      These are all the messages that Medspoint sends to patients now. Patients who asked for no reminders never get one.
      <template v-if="settings.updated_by">Last changed by {{ settings.updated_by }} on {{ formatDateTime(settings.updated_at) }}.</template>
    </p>
    <p v-if="links.length" class="mt-4 flex flex-wrap gap-4 text-sm">
      <RouterLink v-for="link in links" :key="link.route" :to="{ name: link.route }" class="text-link">{{ link.label }}</RouterLink>
    </p>
  </template>

  <ConfirmDialog v-if="asks" title="Stop sending this message?" confirm-label="Stop sending" :action="() => send(true)" @close="asks = false">
    Patients do not get a reminder to order any more. Reminders that are due go to staff, who must call the patient.
  </ConfirmDialog>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import SettingsHeader from '@/modules/settings/components/SettingsHeader.vue';
import { settingsService } from '@/modules/settings/services/settingsService';
import { useFlashStore } from '@/stores/flash';
import { formatDateTime } from '@/utils/format';

const authStore = useAuthStore();
const flash = useFlashStore();
const settings = ref(null);
const loadError = ref('');
const asks = ref(false);
const byEmail = reactive({});

const links = [
  { route: 'reminder-settings', label: 'When reminders are sent', permission: 'reminders.settings' },
  { route: 'inventory-settings', label: 'Forecast settings', permission: 'inventory.adjust' },
].filter(({ permission }) => authStore.can(permission));

function show({ data }) {
  settings.value = data.data;
  for (const { code: name, email } of settings.value.messages) byEmail[name] = email;
}

async function load() {
  loadError.value = '';
  clear();
  try {
    show(await settingsService.messages());
  } catch {
    loadError.value = 'The settings could not be loaded. Try again.';
  }
}

async function send(isConfirmed) {
  flash.clear();
  const answer = await settingsService.saveMessages({
    version: settings.value.version,
    messages: Object.fromEntries(Object.entries(byEmail).map(([name, email]) => [name, { email }])),
    confirm_nothing_sent: isConfirmed,
  });
  show(answer);
  flash.show(answer.data.message, 'They count from the next message.');
}

const { message, code, loading, submit, clear } = useFormSubmit(() => send(false));

const isChanged = (item) => byEmail[item.code] !== item.email;

function save() {
  if (settings.value.messages.some((item) => isChanged(item) && !byEmail[item.code])) asks.value = true;
  else submit();
}

onBeforeRouteLeave(
  () => !authStore.isAuthenticated || !settings.value?.messages.some(isChanged) || window.confirm('You have changes that are not saved. Leave this page?'),
);
onMounted(load);
</script>
