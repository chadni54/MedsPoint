<template>
  <BaseDialog ref="dialog" title="Link duplicate records?" wide @close="emit('close', changed)">
    <p class="mt-2 text-sm text-slate-700">
      {{ patient.full_name }} may have been added twice. Linking shows both records as one profile. Nothing is deleted.
    </p>
    <p v-if="patient.possible_duplicates.length > 1" class="mt-2 text-sm font-medium">
      Pair {{ index + 1 }} of {{ patient.possible_duplicates.length }}
    </p>
    <div class="card mt-4 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Patient ID</th><th scope="col">Name</th><th scope="col">NHS number</th><th scope="col">Contact number</th><th scope="col">Address</th></tr>
        </thead>
        <tbody>
          <tr v-for="record in [patient, other]" :key="record.id">
            <td>{{ record.patient_code }}</td>
            <td>{{ record.full_name }}</td>
            <td class="whitespace-nowrap">{{ formatNhsNumber(record.nhs_number) }}</td>
            <td class="whitespace-nowrap">{{ formatMobile(record.mobile) }}</td>
            <td>{{ record.addresses.length ? addressLine(record.addresses[0]) : 'No address' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="mt-4 flex items-start gap-1 text-sm font-medium text-red-800">
      <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
      Check that the name, NHS number and address match.
    </p>
    <FieldError :message="error" />
    <div class="mt-6 flex flex-wrap justify-end gap-3">
      <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
      <button type="button" class="btn-outline" :disabled="saving" @click="save(markNotDuplicate)">Not a duplicate</button>
      <button type="button" class="btn-primary" :disabled="saving" @click="save(link)">Link records</button>
    </div>
  </BaseDialog>
</template>

<script setup>
import { computed, ref } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { addressLine } from '@/modules/patients/labels';
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';
import { formatMobile, formatNhsNumber } from '@/utils/format';

/** The full record, which holds its possible duplicates. They are shown one after another. */
const props = defineProps({ patient: { type: Object, required: true } });
const emit = defineEmits(['close']);

const flash = useFlashStore();
const dialog = ref(null);
const index = ref(0);
const changed = ref(false);
const saving = ref(false);
const error = ref('');
const other = computed(() => props.patient.possible_duplicates[index.value]);

async function link() {
  const { data } = await patientService.link(props.patient.id, other.value.id);
  flash.show('Records linked', `${data.data.patient.patient_code} is the main record. You can undo the link there.`);
  // After a link the record is a different one, so other pairs are compared again from the list.
  return true;
}

async function markNotDuplicate() {
  await patientService.markNotDuplicate(props.patient.id, other.value.id);
  flash.show('Marked as not a duplicate', 'These two records will not be flagged again.');
  if (index.value + 1 === props.patient.possible_duplicates.length) return true;

  index.value += 1;
  return false;
}

async function save(action) {
  saving.value = true;
  error.value = '';
  try {
    const isFinished = await action();
    changed.value = true;
    if (isFinished) dialog.value.close();
  } catch (failure) {
    error.value = failure.message;
  } finally {
    saving.value = false;
  }
}
</script>
