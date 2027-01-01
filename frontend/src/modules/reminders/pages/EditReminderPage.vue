<template>
  <RouterLink :to="{ name: 'reminder', params: { id } }" class="text-link text-sm">← Reminder</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!reminder" role="status" class="mt-6 text-slate-600">Loading reminder…</p>
  <WarningBox v-else-if="!CHANGEABLE.includes(reminder.status) || reminder.is_being_sent" class="mt-5" title="This reminder cannot be changed now">
    {{ reminder.is_being_sent ? 'The email is being sent. Try again in a minute.' : 'It is finished, or staff must call the patient.' }}
  </WarningBox>
  <ReminderEditForm v-else :key="reminder.version" :reminder="reminder" />
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import ReminderEditForm from '@/modules/reminders/components/ReminderEditForm.vue';
import { useReminder } from '@/modules/reminders/composables';

const CHANGEABLE = ['scheduled', 'sent', 'failed'];

const props = defineProps({ id: { type: String, required: true } });
const { reminder, loadError, load } = useReminder(() => props.id);
</script>
