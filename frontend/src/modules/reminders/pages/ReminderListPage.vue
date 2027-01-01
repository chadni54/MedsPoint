<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Reminders</h1>
      <p class="mt-1 text-sm text-slate-600">{{ shownTab === 'no_reply' ? 'Fewest days left first. Call the patient, then record the reply.' : 'Sent by email on the days set in Reminder settings.' }}</p>
    </div>
    <div class="flex flex-wrap gap-3">
      <RouterLink v-if="canChangeSettings" :to="{ name: 'reminder-settings' }" class="btn-outline">Reminder settings</RouterLink>
      <RouterLink v-if="canEdit" :to="{ name: 'reminder-add' }" class="btn-primary">+ Add reminder</RouterLink>
    </div>
  </header>

  <div v-if="answer" class="mt-5 space-y-3 empty:hidden">
    <WarningBox v-if="!answer.is_setup_complete" title="Complete the reminder settings">
      No reminder is created until each time and the staff call days are filled in.
      <template v-if="canChangeSettings" #action><RouterLink :to="{ name: 'reminder-settings' }" class="btn-outline">Open settings</RouterLink></template>
    </WarningBox>
    <WarningBox v-else-if="!answer.is_email_switched_on" title="Reminder emails are switched off">
      No reminder goes to patients. Call the patients in the tab No reply.
      <template v-if="authStore.can('settings.manage')" #action><RouterLink :to="{ name: 'message-settings' }" class="btn-outline">Open settings</RouterLink></template>
    </WarningBox>
    <WarningBox v-else-if="!answer.is_email_set_up" title="Reminder emails are not sent yet">
      The mailbox for reminders is not set up. Ask an Administrator. Until then, call the patients.
    </WarningBox>
  </div>

  <nav aria-label="Status" class="mt-6 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
    <button
      v-for="(label, tab) in TABS"
      :key="tab"
      type="button"
      class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
      :class="tab === list.tab ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
      :aria-current="tab === list.tab ? 'true' : undefined"
      @click="openTab(tab)"
    >
      {{ label }}<template v-if="answer"> ({{ answer.counts[tab] }})</template>
    </button>
  </nav>

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="load">
    <input
      v-model="list.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by patient, NHS number or medicine"
      aria-label="Search by patient, NHS number or medicine"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="list.filters.gp" aria-label="GP" class="h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600">
      <option value="">GP: All</option>
      <optgroup v-for="surgery in surgeries" :key="surgery.id" :label="surgery.name">
        <option :value="`surgery:${surgery.id}`">All of {{ surgery.name }}</option>
        <option v-for="gp in surgery.gps" :key="gp.id" :value="`gp:${gp.id}`">{{ gp.full_name }}</option>
      </optgroup>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS[shownTab]" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="reminder in answer?.reminders" :key="reminder.id">
          <td><RouterLink :to="{ name: 'reminder', params: { id: reminder.id } }" class="text-link">{{ reminder.patient.full_name }}</RouterLink></td>
          <td v-if="shownTab === 'no_reply'" class="whitespace-nowrap">{{ formatMobile(reminder.patient.mobile) }}</td>
          <td>{{ medicineSummary(reminder) }}</td>
          <td v-if="isByDate" class="whitespace-nowrap">{{ date(reminder.medicine_start_date) }}</td>
          <td class="whitespace-nowrap">{{ date(reminder.medicine_end_date) }}</td>
          <template v-if="isByDate">
            <td class="whitespace-nowrap">{{ reminderDate(reminder) }}</td>
            <td><ReminderStatus :reminder="reminder" /></td>
          </template>
          <template v-else-if="shownTab === 'no_reply'">
            <td class="whitespace-nowrap">{{ reminder.last_sent_at ? formatDayOf(reminder.last_sent_at) : 'Not sent' }}</td>
            <td class="whitespace-nowrap">{{ daysLeft(reminder.days_left) }}</td>
            <td><ReminderStatus :reminder="reminder" /></td>
          </template>
          <template v-else>
            <td class="whitespace-nowrap">{{ formatDayOf(reminder.confirmed_at) }}</td>
            <td>{{ REPLY_CHANNELS[reminder.reply_channel] ?? 'Patient ordered' }}</td>
          </template>
          <td class="whitespace-nowrap">
            <template v-if="shownTab === 'confirmed' && hasNextStep(reminder)">{{ reminder.gp_request ? 'GP request created' : 'Order entered' }}</template>
            <RouterLink v-else-if="shownTab === 'confirmed' && authStore.can('gp_requests.edit')" :to="gpRequestFrom(reminder)" class="btn-primary">Create GP request</RouterLink>
            <button v-else-if="needsReply(reminder)" type="button" class="btn-primary" @click="replyTo = reminder">Record reply</button>
            <RouterLink v-else :to="{ name: 'reminder', params: { id: reminder.id } }" class="btn-outline">View</RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="!answer && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading reminders…</p>
    <div v-if="answer?.meta.total === 0 && !loading" role="status" class="border-t border-slate-200 px-6 py-12 text-center">
      <template v-if="isFiltered">
        <p class="font-semibold">No reminders found</p>
        <p class="mt-1 text-sm text-slate-600">Try another tab, or change the search and the GP.</p>
        <button type="button" class="btn-outline mt-5" @click="list.clearFilters()">Clear filters</button>
      </template>
      <template v-else-if="shownTab === 'today'">
        <p class="font-semibold">No reminders due today</p>
        <template v-if="answer.next_date">
          <p class="mt-1 text-sm text-slate-600">The next reminder is on {{ formatDate(answer.next_date) }}.</p>
          <button type="button" class="btn-outline mt-5" @click="openTab('upcoming')">View upcoming</button>
        </template>
      </template>
      <p v-else class="font-semibold">{{ EMPTY[shownTab] }}</p>
    </div>
  </div>
  <PageButtons v-if="answer?.meta.total" :meta="answer.meta" @change="openPage" />

  <ReplyDialog v-if="replyTo" :reminder="replyTo" @saved="replySaved" @outdated="load" @close="replyTo = null" />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import ReminderStatus from '@/modules/reminders/components/ReminderStatus.vue';
import ReplyDialog from '@/modules/reminders/components/ReplyDialog.vue';
import { AFTER_REPLY, REPLY_CHANNELS, TABS, canRecordReply, daysLeft, gpRequestFrom, hasNextStep, medicineSummary } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { useReminderListStore } from '@/modules/reminders/stores/reminderList';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDayOf, formatMobile } from '@/utils/format';

const BY_DATE = ['Patient', 'Medicines', 'Medicine start', 'Medicine ends', 'Reminder date', 'Status', 'Action'];
const COLUMNS = {
  today: BY_DATE,
  upcoming: BY_DATE,
  no_reply: ['Patient', 'Contact number', 'Medicines', 'Medicine ends', 'Last reminder', 'Days left', 'Status', 'Action'],
  confirmed: ['Patient', 'Medicines', 'Medicine ends', 'Confirmed on', 'Reply by', 'Next step'],
};
const EMPTY = { upcoming: 'No upcoming reminders', no_reply: 'No patients to call', confirmed: 'No confirmed reminders' };
const TYPING_PAUSE = 300;

const authStore = useAuthStore();
const flash = useFlashStore();
const list = useReminderListStore();
list.openFor(authStore.user.id);

// { reminders, counts, next_date, is_setup_complete, is_email_set_up, is_email_switched_on, meta }
const answer = ref(null);
const surgeries = ref([]);
const loading = ref(false);
const loadError = ref('');
const replyTo = ref(null);
// The tab that the rows belong to. The open tab changes before its rows arrive.
const shownTab = ref(list.tab);

const canEdit = computed(() => authStore.can('reminders.edit'));
const canChangeSettings = computed(() => authStore.can('reminders.settings'));
const isByDate = computed(() => ['today', 'upcoming'].includes(shownTab.value));
const isFiltered = computed(() => Boolean(list.filters.search.trim() || list.filters.gp));

const date = (value) => (value ? formatDate(value) : '—');
// Today is about the message that went, Upcoming about the next one.
function reminderDate({ status, next_reminder: next, last_sent_at: sentAt }) {
  if (sentAt && (shownTab.value === 'today' || !next) && status !== 'scheduled') return formatDayOf(sentAt);
  return date(next?.send_date);
}
// A failed email is looked at first: the address may be wrong.
const needsReply = (reminder) =>
  canEdit.value && canRecordReply(reminder) && !reminder.is_being_sent && (shownTab.value === 'no_reply' || (shownTab.value === 'today' && reminder.status === 'sent'));

let latestRequest = 0;
let typingTimer = null;

async function load() {
  clearTimeout(typingTimer);
  const request = ++latestRequest;
  const query = list.query();
  loading.value = true;
  loadError.value = '';

  try {
    const { data } = await reminderService.search(query);
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    answer.value = data.data;
    shownTab.value = query.tab;
    const { last_page: lastPage } = answer.value.meta;
    if (answer.value.reminders.length === 0 && list.page > lastPage) openPage(lastPage);
  } catch (error) {
    if (request === latestRequest) {
      loadError.value = error.status === 429 ? 'Too many requests. Wait a minute and try again.' : 'Reminders could not be loaded. Try again.';
    }
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openPage(page) {
  list.page = page;
  load();
}

function openTab(tab) {
  list.showTab(tab);
  load();
}

function replySaved(patientAnswer, message) {
  flash.show(message, AFTER_REPLY[patientAnswer]);
  // The next step is there (screen 50).
  if (patientAnswer === 'needs_medicine') openTab('confirmed');
  else load();
}

watch(
  () => list.filters.search,
  () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => openPage(1), TYPING_PAUSE);
  },
);
watch(
  () => list.filters.gp,
  () => openPage(1),
);
onBeforeUnmount(() => clearTimeout(typingTimer));

onMounted(async () => {
  load();
  try {
    surgeries.value = (await gpSurgeryService.all()).data.data.gp_surgeries;
  } catch {
    // The list works without the GP filter.
  }
});
</script>
