<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(page)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="text-slate-600">Loading reminders…</p>
  <template v-else>
    <div v-if="canAdd" class="mb-4 flex justify-end">
      <RouterLink :to="{ name: 'reminder-add', query: { patient: patient.id } }" class="btn-outline">+ Add reminder</RouterLink>
    </div>
    <div v-if="meta.total === 0" class="card px-6 py-10 text-center">
      <p class="font-semibold">No reminders yet</p>
      <p v-if="patient.prescription_type !== 'repeat'" class="mt-1 text-sm text-slate-600">Only Repeat patients get reminders.</p>
    </div>
    <template v-else>
      <div class="card relative overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
          </thead>
          <tbody>
            <tr v-for="reminder in reminders" :key="reminder.id">
              <td>{{ medicineSummary(reminder) }}</td>
              <td class="whitespace-nowrap">{{ reminder.medicine_start_date ? formatDate(reminder.medicine_start_date) : '—' }}</td>
              <td class="whitespace-nowrap">{{ reminder.medicine_end_date ? formatDate(reminder.medicine_end_date) : '—' }}</td>
              <td class="whitespace-nowrap">{{ reminder.next_reminder ? dateAndTime(reminder.next_reminder) : '—' }}</td>
              <td>
                <ReminderStatus :reminder="reminder" />
                <span v-if="reminder.close_reason" class="mt-1 block text-slate-600">{{ CLOSE_REASONS[reminder.close_reason] }}</span>
              </td>
              <td><RouterLink :to="{ name: 'reminder', params: { id: reminder.id } }" class="text-link">View<span class="sr-only"> reminder for {{ medicineSummary(reminder) }}</span></RouterLink></td>
            </tr>
          </tbody>
        </table>
      </div>
      <PageButtons :meta="meta" @change="load" />
    </template>
  </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import ReminderStatus from '@/modules/reminders/components/ReminderStatus.vue';
import { CLOSE_REASONS, dateAndTime, medicineSummary } from '@/modules/reminders/labels';
import { reminderService } from '@/modules/reminders/services/reminderService';
import { formatDate } from '@/utils/format';

/** The Reminders tab of the patient record, with the closed ones too (REM-35). */
const COLUMNS = ['Medicines', 'Counted from', 'Medicine ends', 'Next reminder', 'Status', 'Action'];

const props = defineProps({ patient: { type: Object, required: true } });

const authStore = useAuthStore();
const reminders = ref([]);
const meta = ref(null);
const page = ref(1);
const loadError = ref('');

const canAdd = computed(() => authStore.can('reminders.edit') && props.patient.status === 'active' && props.patient.prescription_type === 'repeat');

async function load(newPage) {
  page.value = newPage;
  loadError.value = '';
  try {
    const { data } = await reminderService.search({ patient_id: props.patient.id, page: newPage });
    ({ reminders: reminders.value, meta: meta.value } = data.data);
  } catch {
    loadError.value = 'Reminders could not be loaded.';
  }
}

onMounted(() => load(1));
</script>
