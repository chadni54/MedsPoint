<template>
  <div>
    <button type="button" class="btn-outline" :popovertarget="id" :disabled="loading" @click="place">
      {{ loading ? 'Exporting…' : 'Export CSV/Excel' }}
    </button>
    <ul :id="id" ref="menu" popover class="fixed m-0 w-44 rounded-lg border border-slate-300 bg-white py-1 text-sm shadow-lg">
      <li v-for="(label, format) in FORMATS" :key="format">
        <button type="button" class="block w-full cursor-pointer px-4 py-2 text-left hover:bg-slate-100" @click="choose(format)">
          {{ label }}
        </button>
      </li>
    </ul>
    <FieldError :message="error" />
  </div>
</template>

<script setup>
import { ref, useId } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';
import { patientService } from '@/modules/patients/services/patientService';

const FORMATS = { csv: 'CSV file', xlsx: 'Excel file' };

/** The filters of the list, so that the file holds the same patients. */
const props = defineProps({ query: { type: Function, required: true } });

const id = useId();
const menu = ref(null);
const loading = ref(false);
const error = ref('');

function place(event) {
  const { left, bottom } = event.currentTarget.getBoundingClientRect();
  Object.assign(menu.value.style, { left: `${left}px`, top: `${bottom + 4}px` });
}

async function choose(format) {
  menu.value.hidePopover();
  loading.value = true;
  error.value = '';
  try {
    const { data, headers } = await patientService.exportFile({ ...props.query(), format });
    download(data, headers['content-disposition']?.match(/filename="?([^";]+)/)?.[1] ?? `patients.${format}`);
  } catch (failure) {
    error.value = failure.message;
  } finally {
    loading.value = false;
  }
}

function download(blob, filename) {
  const url = URL.createObjectURL(blob);
  Object.assign(document.createElement('a'), { href: url, download: filename }).click();
  // Later, because some browsers start reading the file after the click.
  setTimeout(() => URL.revokeObjectURL(url), 10000);
}
</script>
