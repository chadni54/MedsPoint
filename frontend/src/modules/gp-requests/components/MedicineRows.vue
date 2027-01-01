<template>
  <fieldset class="min-w-0">
    <legend class="text-sm font-semibold text-slate-800">Medicines *</legend>
    <div class="card mt-1.5 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Medicine</th><th scope="col">Ends on</th><th scope="col">Strength</th><th scope="col">Quantity</th><th scope="col">Remove</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in rows" :key="row.key">
            <td>
              <select v-model="row.name" :class="control(index, 'medicine_id')" :aria-label="`Medicine ${index + 1}`" :aria-invalid="isWrong(index, 'medicine_id')" @change="nameChanged(row)">
                <option value="" disabled>Select medicine</option>
                <option v-for="name in names" :key="name" :value="name">{{ name }}</option>
              </select>
            </td>
            <td class="pt-5.5! whitespace-nowrap">{{ endDates[row.medicine_id] ? formatDate(endDates[row.medicine_id]) : '—' }}</td>
            <td>
              <select v-model="row.medicine_id" :disabled="!row.name" :class="control(index, 'medicine_id')" :aria-label="`Strength ${index + 1}`" :aria-invalid="isWrong(index, 'medicine_id')">
                <option value="" disabled>Select</option>
                <option v-for="medicine in variants(row.name)" :key="medicine.id" :value="medicine.id">{{ variantLabel(medicine) }}</option>
              </select>
            </td>
            <td>
              <div class="flex items-center gap-2">
                <input
                  v-model="row.quantity"
                  inputmode="numeric"
                  autocomplete="off"
                  maxlength="6"
                  placeholder="Required"
                  :class="control(index, 'quantity')"
                  class="max-w-28"
                  :aria-label="`Quantity ${index + 1}`"
                  :aria-invalid="isWrong(index, 'quantity')"
                />
                <span class="text-slate-600">{{ medicines.find(({ id }) => id === row.medicine_id)?.unit }}</span>
              </div>
            </td>
            <td>
              <button type="button" class="mt-1.5 cursor-pointer rounded p-1.5 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600" :aria-label="`Remove ${row.name || `row ${index + 1}`}`" @click="rows.splice(index, 1)">
                <XMarkIcon class="h-5 w-5" aria-hidden="true" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="rows.length === 0" class="border-t border-slate-200 p-6 text-center text-sm text-slate-600">No medicines on this request</p>
    </div>
    <FieldError :message="message" />
    <div class="mt-3 flex flex-wrap items-center gap-4">
      <button type="button" class="btn-outline" @click="rows.push(emptyRow())">+ Add medicine</button>
      <p class="text-sm text-slate-600">Medicines that end within the same 7 days go in one request.</p>
    </div>
  </fieldset>
</template>

<script>
let nextKey = 0;

/** The key keeps each row's fields with it when another row is removed. */
export const newRow = (row) => ({ key: ++nextKey, ...row });
export const emptyRow = () => newRow({ name: '', medicine_id: '', quantity: '' });
</script>

<script setup>
import { computed } from 'vue';
import { XMarkIcon } from '@heroicons/vue/20/solid';
import FieldError from '@/components/ui/FieldError.vue';
import { productDetails } from '@/modules/medicines/labels';
import { formatDate } from '@/utils/format';

const CONTROL =
  'block h-11 w-full min-w-28 rounded-md border bg-white px-3 placeholder:text-slate-500 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600 disabled:bg-slate-100';

const props = defineProps({
  // What can be chosen: { id, name, product_name, strength, dosage_form, unit, pack_size }.
  medicines: { type: Array, required: true },
  // Medicine ID => "YYYY-MM-DD".
  endDates: { type: Object, default: () => ({}) },
  errors: { type: Object, required: true },
});
const rows = defineModel({ type: Array, required: true });

const names = computed(() => [...new Set(props.medicines.map(({ name }) => name))].sort((a, b) => a.localeCompare(b)));
const variants = (name) => props.medicines.filter((medicine) => medicine.name === name);

/** The form and product are needed only when one strength exists more than once. */
function variantLabel(medicine) {
  const strength = medicine.strength || 'No strength';
  const same = variants(medicine.name).filter((other) => other.strength === medicine.strength);
  return same.length > 1 ? `${strength} (${productDetails(medicine, same)})` : strength;
}

function nameChanged(row) {
  const choices = variants(row.name);
  row.medicine_id = choices.length === 1 ? choices[0].id : '';
}

const isWrong = (index, field) => Boolean(props.errors[`items.${index}.${field}`]);
const control = (index, field) => [CONTROL, isWrong(index, field) ? 'border-2 border-red-800' : 'border-slate-500'];

/** All problems of the table in one line, each once. */
const message = computed(() => {
  const found = Object.entries(props.errors).filter(([field]) => field === 'items' || field.startsWith('items.'));
  return [...new Set(found.map(([, messages]) => messages[0]))].join(' ');
});
</script>
