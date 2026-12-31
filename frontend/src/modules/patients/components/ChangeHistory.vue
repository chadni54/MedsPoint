<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(1)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="text-sm text-slate-600">Loading changes…</p>
  <div v-else-if="meta.total === 0" class="card px-6 py-10 text-center">
    <p class="font-semibold">No changes yet</p>
    <p class="mt-1 text-sm text-slate-600">Every change to this patient will show here.</p>
  </div>
  <template v-else>
    <div class="card overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="change in changes" :key="change.id">
            <td class="whitespace-nowrap">{{ formatDateTime(change.created_at) }}</td>
            <td>
              {{ changeField(change) }}
              <span v-if="change.patient_code !== patient.patient_code" class="block text-slate-600">{{ change.patient_code }}</span>
            </td>
            <td class="break-words">{{ changeValue(change.field, change.old_value) }}</td>
            <td class="break-words">{{ changeValue(change.field, change.new_value) }}</td>
            <td>{{ change.changed_by }}</td>
            <td>{{ changeSource(change) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <PageButtons :meta="meta" @change="load" />
  </template>
</template>

<script setup>
import { ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { changeField, changeSource, changeValue } from '@/modules/patients/labels';
import { patientService } from '@/modules/patients/services/patientService';
import { formatDateTime } from '@/utils/format';

const COLUMNS = ['Date and time', 'What changed', 'Old value', 'New value', 'Changed by', 'Where'];

const props = defineProps({ patient: { type: Object, required: true } });
const changes = ref([]);
const meta = ref(null);
const loadError = ref('');

async function load(page) {
  loadError.value = '';
  try {
    const { data } = await patientService.changes(props.patient.id, page);
    ({ changes: changes.value, meta: meta.value } = data.data);
  } catch {
    loadError.value = 'The change history could not be loaded.';
  }
}

// The record is read again after each change, so new rows show at once.
watch(() => props.patient, () => load(1), { immediate: true });
</script>
