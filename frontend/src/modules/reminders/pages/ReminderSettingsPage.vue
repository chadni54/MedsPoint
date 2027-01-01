<template>
  <RouterLink :to="{ name: 'reminders' }" class="text-link text-sm">← Reminders</RouterLink>
  <header class="mt-3">
    <h1 class="text-2xl font-semibold">Reminder settings</h1>
    <p class="mt-1 text-sm text-slate-600">Used for every new reminder. Staff can change them for one patient.</p>
  </header>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!settings" role="status" class="mt-6 text-slate-600">Loading settings…</p>
  <ReminderSettingsForm v-else :key="settings.updated_at" :settings="settings" @saved="settings = $event" />
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ReminderSettingsForm from '@/modules/reminders/components/ReminderSettingsForm.vue';
import { reminderService } from '@/modules/reminders/services/reminderService';

const settings = ref(null);
const loadError = ref('');

async function load() {
  loadError.value = '';
  try {
    settings.value = (await reminderService.settings()).data.data.settings;
  } catch {
    loadError.value = 'The settings could not be loaded.';
  }
}

onMounted(load);
</script>
