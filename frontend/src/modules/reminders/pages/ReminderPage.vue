<template>
  <RouterLink :to="{ name: 'reminders' }" class="text-link text-sm">← Reminders</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!reminder && !loadError" role="status" class="mt-6 text-slate-600">Loading reminder…</p>
  <template v-if="reminder">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ patient.full_name }} <ReminderStatus :reminder="reminder" /></h1>
        <p class="mt-1 text-sm text-slate-600">
          {{ patient.patient_code }} · {{ PRESCRIPTION_TYPES[patient.prescription_type] }} · {{ patient.gp }} · {{ formatMobile(patient.mobile) }}
          <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'patient', params: { id: patient.id } }" class="text-link ml-2">View patient</RouterLink>
        </p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="lastMessage" type="button" class="btn-outline" @click="openMessage(lastMessage)">View message</button>
        <template v-if="canEdit && !reminder.is_being_sent">
          <button v-if="isOpen(reminder)" type="button" class="btn-outline" @click="dialog = 'remove'">Remove reminder</button>
          <RouterLink v-if="canChange" :to="{ name: 'reminder-edit', params: { id: reminder.id } }" class="btn-outline">Change reminder</RouterLink>
          <RouterLink v-if="reminder.status === 'failed' && authStore.can('patients.edit')" :to="{ name: 'patient-edit', params: { id: patient.id } }" class="btn-outline">Edit contact details</RouterLink>
          <button v-if="canSendAgain && reminder.status === 'failed'" type="button" class="btn-outline" :disabled="loading" @click="run(sendAgain)">Send again</button>
          <button v-if="canRecordReply(reminder)" type="button" class="btn-primary" @click="dialog = 'reply'">Record reply</button>
        </template>
        <RouterLink v-if="reminder.status === 'confirmed' && !hasNextStep(reminder) && authStore.can('gp_requests.edit')" :to="gpRequestFrom(reminder)" class="btn-primary">Create GP request</RouterLink>
        <RouterLink v-if="reminder.gp_request && authStore.can('gp_requests.view')" :to="{ name: 'gp-request', params: { id: reminder.gp_request.id } }" class="btn-outline">View GP request</RouterLink>
      </div>
    </header>

    <div class="mt-5 space-y-4 empty:hidden">
      <ErrorBox v-if="actionError">
        {{ actionError }}
        <button type="button" class="btn-outline" @click="reload">Reload</button>
      </ErrorBox>
      <p v-if="reminder.is_being_sent" role="status" class="card bg-slate-50 px-4 py-3 text-sm">
        <span class="font-semibold">Sending the email.</span> If the mail server does not answer, Medspoint tries again for 15 minutes. You can leave this page.
      </p>
      <WarningBox v-else-if="wasNotSent(reminder)" title="No message was sent">{{ FAILURES[reminder.failure_reason] }}</WarningBox>
      <WarningBox v-else-if="reminder.status === 'failed'" title="The email did not reach the patient">
        {{ FAILURES[reminder.failure_reason] }} Check the email address and send again, or call the patient.
      </WarningBox>
      <WarningBox v-else-if="isOpen(reminder) && !patient.reminders_allowed" title="This patient asked for no reminders">No message goes. Staff call the patient instead.</WarningBox>
      <WarningBox v-else-if="isOpen(reminder) && !patient.email" title="No email address">{{ FAILURES.no_email }}</WarningBox>
    </div>

    <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
      <div v-for="card in cards" :key="card.label" class="card p-4">
        <dt class="text-slate-600">{{ card.label }}</dt>
        <dd class="mt-1 text-lg font-semibold">{{ card.value }}</dd>
      </div>
    </dl>

    <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
      <div class="min-w-0 space-y-5 text-sm lg:col-span-2">
        <section>
          <h2 class="font-semibold">Medicines</h2>
          <div class="card mt-2 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr><th scope="col">Medicine</th><th scope="col">Quantity</th><th scope="col">Lasts</th><th scope="col">Ends on</th></tr>
              </thead>
              <tbody>
                <tr v-for="medicine in reminder.medicines" :key="medicine.medicine_id">
                  <td>{{ medicine.label }}</td>
                  <td>{{ medicine.quantity_label }}</td>
                  <td>{{ countDays(medicine.days_of_supply) }}</td>
                  <td class="whitespace-nowrap">{{ medicine.end_date ? formatDate(medicine.end_date) : '—' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="reminder.order" class="mt-2 text-slate-600">
            From order
            <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: reminder.order.id } }" class="text-link">{{ reminder.order.order_code }}</RouterLink>
            <template v-else>{{ reminder.order.order_code }}</template>
          </p>
        </section>

        <section>
          <h2 class="font-semibold">Messages</h2>
          <div class="card mt-2 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr><th scope="col">Date</th><th scope="col">Channel</th><th scope="col">Sent to</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Action</span></th></tr>
              </thead>
              <tbody>
                <tr v-for="message in reminder.messages" :key="message.id">
                  <td class="whitespace-nowrap">{{ formatDateTime(message.finished_at ?? message.created_at) }}</td>
                  <td>Email</td>
                  <td class="break-all">{{ message.sent_to }}</td>
                  <td>{{ RESULTS[message.result] }}<span v-if="message.failure_reason" class="block text-red-800">{{ FAILURES[message.failure_reason] }}</span></td>
                  <td><button type="button" class="text-link cursor-pointer" :aria-label="`View message of ${formatDateTime(message.created_at)}`" @click="openMessage(message)">View</button></td>
                </tr>
                <tr v-for="time in waitingTimes" :key="time.days_before" class="text-slate-600">
                  <td class="whitespace-nowrap">{{ dateAndTime(time) }}</td>
                  <td>Email</td>
                  <td class="break-all">{{ patient.email ?? '—' }}</td>
                  <td>{{ time.status === 'planned' ? 'Planned' : 'Stopped' }}</td>
                  <td />
                </tr>
              </tbody>
            </table>
            <p v-if="!reminder.messages.length && !waitingTimes.length" class="border-t border-slate-200 p-6 text-center text-slate-600">No messages</p>
          </div>
        </section>
        <p v-if="reminder.reply_note" class="break-words">Note: {{ reminder.reply_note }}</p>
      </div>
      <ReminderProgress :reminder="reminder" />
    </div>

    <ReplyDialog v-if="dialog === 'reply'" :reminder="reminder" @saved="replySaved" @outdated="load" @close="dialog = null" />
    <MessageDialog
      v-if="dialog === 'message'"
      :to="`${patient.full_name} · ${message.sent_to}`"
      :parts="[{ title: 'Email', text: message.text }]"
      :can-send-again="canSendAgain"
      @send-again="run(sendAgain)"
      @close="dialog = null"
    />
    <ConfirmDialog v-if="dialog === 'remove'" title="Remove this reminder?" confirm-label="Remove reminder" :action="remove" @close="dialog = null">
      No more messages go to {{ patient.full_name }} for this supply. The reminder stays on the patient record as closed.
    </ConfirmDialog>
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { usePolling } from '@/modules/gp-requests/composables';
import { PRESCRIPTION_TYPES } from '@/modules/patients/labels';
import MessageDialog from '@/modules/reminders/components/MessageDialog.vue';
import ReminderProgress from '@/modules/reminders/components/ReminderProgress.vue';
import ReminderStatus from '@/modules/reminders/components/ReminderStatus.vue';
import ReplyDialog from '@/modules/reminders/components/ReplyDialog.vue';
import { useReminder } from '@/modules/reminders/composables';
import { AFTER_REPLY, FAILURES, RESULTS, canRecordReply, countDays, dateAndTime, gpRequestFrom, hasNextStep, isOpen, wasNotSent } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDateTime, formatDayOf, formatMobile } from '@/utils/format';

const POLL_EVERY = 3000;

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const flash = useFlashStore();
const { reminder, loadError, load } = useReminder(() => props.id);

const dialog = ref(null);
// The message that the open dialog shows.
const message = ref(null);

const patient = computed(() => reminder.value.patient);
const canEdit = computed(() => authStore.can('reminders.edit'));
const lastMessage = computed(() => reminder.value.messages.at(-1));
// Messages without an email yet. While the reminder is open, a stopped one was only taken out of the list.
const waitingTimes = computed(() => reminder.value.times.filter(({ status }) => status === 'planned' || (status === 'stopped' && !isOpen(reminder.value))));
const canChange = computed(() => reminder.value.status === 'scheduled' || (['sent', 'failed'].includes(reminder.value.status) && waitingTimes.value.length > 0));
// The server checks the same.
const canSendAgain = computed(
  () =>
    canEdit.value &&
    canRecordReply(reminder.value) &&
    !reminder.value.is_being_sent &&
    Boolean(patient.value.email) &&
    patient.value.reminders_allowed &&
    reminder.value.days_left >= 0,
);

const cards = computed(() => {
  const { medicines, medicine_start_date: start, medicine_end_date: end, next_reminder: next, last_sent_at: sentAt } = reminder.value;
  const first = medicines.find((medicine) => medicine.end_date === end) ?? medicines[0];
  return [
    { label: 'Medicine start', value: start ? formatDate(start) : '—' },
    { label: 'Medicine for', value: countDays(first.days_of_supply) },
    { label: 'Medicine ends', value: end ? formatDate(end) : '—' },
    { label: 'Reminder date', value: sentAt ? formatDayOf(sentAt) : next ? formatDate(next.send_date) : '—' },
  ];
});

usePolling(() => reminder.value?.is_being_sent === true, load, POLL_EVERY);

// Only the person who pressed Send again gets a message about it.
let isSender = false;
watch(reminder, (loaded) => {
  if (!loaded || !isSender || loaded.is_being_sent) return;
  isSender = false;
  if (loaded.status === 'sent') flash.show(`Message sent to ${loaded.patient.full_name}`);
});

let action = null;
const { errors, message: failure, loading, submit, clear } = useFormSubmit(() => action());
// The buttons here have no fields, so a problem with one is shown at the top.
const actionError = computed(() => failure.value || Object.values(errors.value)[0]?.[0] || '');

function run(newAction) {
  if (loading.value) return;
  action = newAction;
  flash.clear();
  submit();
}

async function reload() {
  clear();
  await load();
}

async function sendAgain() {
  await reminderService.sendAgain(reminder.value.id, reminder.value.version);
  isSender = true;
  await load();
}

async function remove() {
  const { data } = await reminderService.close(reminder.value.id, reminder.value.version);
  flash.show(data.message);
  await load();
}

function openMessage(chosen) {
  message.value = chosen;
  dialog.value = 'message';
}

function replySaved(answer, text) {
  flash.show(text, AFTER_REPLY[answer]);
  load();
}
</script>
