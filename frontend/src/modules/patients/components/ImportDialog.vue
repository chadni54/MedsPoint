<template>
  <BaseDialog ref="dialog" title="Import patients" wide @close="emit('close')">
    <template v-if="!done">
      <p class="mt-2 text-sm text-slate-700">
        Fill in the template, one patient on each row, and save it as Excel or CSV. The GP surgery and GP must already be in MedsPoint, with the same
        name. Patients who are already here are skipped, not changed.
      </p>
      <button type="button" class="btn-outline mt-4" :disabled="downloading" @click="downloadTemplate">
        {{ downloading ? 'Downloading…' : 'Download template' }}
      </button>

      <label :for="fileId" class="mt-5 block text-sm font-semibold text-slate-800">Patient file (CSV or Excel)</label>
      <input
        :id="fileId"
        type="file"
        accept=".csv,.xlsx"
        :disabled="busy"
        class="mt-1.5 block w-full cursor-pointer rounded-md border border-slate-500 text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:font-medium focus:outline-2 focus:outline-brand-600"
        @change="chooseFile"
      />
      <p v-if="checking" role="status" class="mt-3 text-sm text-slate-600">Checking the file…</p>
    </template>
    <FieldError :message="error" />

    <div v-if="result" role="status" class="mt-5">
      <p class="font-semibold">{{ summary }}</p>
      <p v-if="!done && result.invalid > 0" class="mt-1 text-sm text-slate-600">
        Rows with errors are not added. Correct them and import the file again: patients already added are skipped.
      </p>
      <div v-if="result.rows.length > 0" class="card mt-3 max-h-72 overflow-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Row</th>
              <th scope="col">Name</th>
              <th scope="col">Result</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in result.rows" :key="row.row">
              <td>{{ row.row }}</td>
              <td class="break-words">{{ row.full_name ?? '—' }}</td>
              <td>
                <p class="font-medium" :class="row.status === 'invalid' && 'text-red-800'">{{ label(row.status) }}</p>
                <p v-for="text in row.messages" :key="text" class="break-words text-slate-700">{{ text }}</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-6 flex justify-end gap-3">
      <button v-if="done" type="button" class="btn-primary" @click="dialog.close()">Close</button>
      <template v-else>
        <button type="button" class="btn-outline" :disabled="importing" @click="dialog.close()">Cancel</button>
        <button type="button" class="btn-primary" :disabled="busy || !result?.ready" @click="importFile">
          {{ importing ? 'Adding…' : result?.ready ? `Add ${patientCount(result.ready)}` : 'Add patients' }}
        </button>
      </template>
    </div>
  </BaseDialog>
</template>

<script setup>
import { computed, ref, useId } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { patientService } from '@/modules/patients/services/patientService';
import { downloadBlob } from '@/utils/download';

/** Checks a file first, and adds its patients only after the person agrees. */
const emit = defineEmits(['close', 'imported']);

const fileId = useId();
const dialog = ref(null);
const file = ref(null);
const result = ref(null);
const error = ref('');
const downloading = ref(false);
const checking = ref(false);
const importing = ref(false);
const done = ref(false);

const busy = computed(() => checking.value || importing.value);
const summary = computed(() => {
  const { ready, existing, invalid } = result.value;
  return [
    `${patientCount(ready)} ${done.value ? 'added' : 'ready to add'}`,
    existing > 0 && `${existing} already here`,
    invalid > 0 && `${invalid} with errors`,
  ]
    .filter(Boolean)
    .join(' · ');
});

function patientCount(count) {
  return `${count} ${count === 1 ? 'patient' : 'patients'}`;
}

function label(status) {
  if (status === 'invalid') return 'Error';
  if (status === 'existing') return 'Already here';
  return done.value ? 'Added, please check' : 'Ready, please check';
}

/** The API answers with a message for the file, or with one for the whole request. */
function messageOf(failure) {
  if (failure.status === 429) return 'Too many requests. Wait a minute and try again.';
  return Object.values(failure.errors ?? {})[0]?.[0] ?? failure.message;
}

async function downloadTemplate() {
  downloading.value = true;
  error.value = '';
  try {
    downloadBlob((await patientService.importTemplate()).data, 'patients-template.xlsx');
  } catch (failure) {
    error.value = messageOf(failure);
  } finally {
    downloading.value = false;
  }
}

async function chooseFile(event) {
  const input = event.target;
  file.value = input.files[0] ?? null;
  result.value = null;
  error.value = '';
  if (!file.value) return;

  checking.value = true;
  try {
    result.value = (await patientService.checkImport(file.value)).data.data.import;
  } catch (failure) {
    error.value = messageOf(failure);
    // Choosing the same file again, after correcting it, must start a new check.
    input.value = '';
  } finally {
    checking.value = false;
  }
}

async function importFile() {
  importing.value = true;
  error.value = '';
  try {
    result.value = (await patientService.importFile(file.value)).data.data.import;
    done.value = true;
    emit('imported');
  } catch (failure) {
    error.value = messageOf(failure);
  } finally {
    importing.value = false;
  }
}
</script>
