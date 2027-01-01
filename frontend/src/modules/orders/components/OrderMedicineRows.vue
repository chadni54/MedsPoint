<template>
  <fieldset class="min-w-0">
    <legend class="text-sm font-semibold text-slate-800">Medicines *</legend>
    <div class="card mt-1.5 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr>
            <th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th>
            <th scope="col"><span class="sr-only">Remove</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in rows" :key="row.key">
            <td>
              <select v-model="row.name" :class="control(index, 'medicine_id')" class="min-w-34" :aria-label="`Medicine ${index + 1}`" :aria-invalid="isWrong(index, 'medicine_id')" @change="nameChanged(row)">
                <option value="" disabled>Select medicine</option>
                <option v-for="name in names" :key="name" :value="name">{{ name }}</option>
              </select>
            </td>
            <td>
              <select v-model="row.strength" :disabled="!row.name" :class="control(index, 'medicine_id')" class="min-w-26" :aria-label="`Strength ${index + 1}`" :aria-invalid="isWrong(index, 'medicine_id')" @change="strengthChanged(row)">
                <option :value="null" disabled>Select</option>
                <option v-for="strength in strengths(row)" :key="strength" :value="strength">{{ strength || 'None' }}</option>
              </select>
            </td>
            <td>
              <select v-model="row.medicine_id" :disabled="row.strength === null" :class="control(index, 'medicine_id')" class="min-w-28" :aria-label="`Form ${index + 1}`" :aria-invalid="isWrong(index, 'medicine_id')">
                <option value="" disabled>Select</option>
                <option v-for="medicine in variants(row)" :key="medicine.id" :value="medicine.id">{{ productDetails(medicine, variants(row)) }}</option>
              </select>
            </td>
            <td v-for="field in NUMBERS" :key="field.name">
              <input
                v-model="row[field.name]"
                inputmode="numeric"
                autocomplete="off"
                maxlength="6"
                :class="control(index, field.name)"
                class="min-w-16"
                :aria-label="`${field.label} ${index + 1}`"
                :aria-invalid="isWrong(index, field.name)"
              />
            </td>
            <td>
              <input v-model="row.start_date" type="date" min="2000-01-01" max="2099-12-31" :class="control(index, 'start_date')" :aria-label="`Start date ${index + 1}`" :aria-invalid="isWrong(index, 'start_date')" />
            </td>
            <td class="pt-5.5! whitespace-nowrap">{{ endDate(row) }}</td>
            <td>
              <button type="button" class="mt-1.5 cursor-pointer rounded p-1.5 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600" :aria-label="`Remove ${row.name || `row ${index + 1}`}`" @click="rows.splice(index, 1)">
                <XMarkIcon class="h-5 w-5" aria-hidden="true" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="rows.length === 0" class="border-t border-slate-200 p-6 text-center text-sm text-slate-600">No medicines on this order</p>
    </div>
    <FieldError v-for="message in messages" :key="message" :message="message" />
    <button type="button" class="btn-outline mt-3" @click="rows.push(emptyRow())">+ Add medicine</button>
  </fieldset>
</template>

<script>
import { todayInUk } from '@/modules/gp-requests/labels';

let nextKey = 0;

/** The key keeps each row's fields with it when another row is removed. */
export const rowOf = (item) => ({
  key: ++nextKey,
  name: item.medicine_name,
  strength: item.strength,
  medicine_id: item.medicine_id,
  quantity: String(item.quantity),
  days_of_supply: item.days_of_supply ? String(item.days_of_supply) : '',
  start_date: item.start_date ?? todayInUk(),
});
export const emptyRow = () => ({ ...rowOf({ medicine_name: '', medicine_id: '', quantity: '' }), strength: null });
</script>

<script setup>
import { computed } from 'vue';
import { XMarkIcon } from '@heroicons/vue/20/solid';
import FieldError from '@/components/ui/FieldError.vue';
import { productDetails } from '@/modules/medicines/labels';
import { endsOn } from '@/modules/orders/labels';
import { formatDate } from '@/utils/format';

const COLUMNS = ['Medicine', 'Strength', 'Form', 'Quantity', 'Days of supply', 'Start date', 'Ends on'];
const NUMBERS = [
  { name: 'quantity', label: 'Quantity' },
  { name: 'days_of_supply', label: 'Days of supply' },
];
const CONTROL =
  'block h-11 w-full rounded-md border bg-white px-2.5 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600 disabled:bg-slate-100';

const props = defineProps({
  // What can be chosen: { id, name, product_name, strength, dosage_form, unit, pack_size }.
  medicines: { type: Array, required: true },
  errors: { type: Object, required: true },
});
const rows = defineModel({ type: Array, required: true });

const unique = (values) => [...new Set(values)];
const names = computed(() => unique(props.medicines.map(({ name }) => name)).sort((a, b) => a.localeCompare(b)));
const strengths = (row) => unique(props.medicines.filter(({ name }) => name === row.name).map(({ strength }) => strength));
const variants = (row) => props.medicines.filter(({ name, strength }) => name === row.name && strength === row.strength);

// Nobody has to choose when there is only one.
function nameChanged(row) {
  const choices = strengths(row);
  row.strength = choices.length === 1 ? choices[0] : null;
  strengthChanged(row);
}

function strengthChanged(row) {
  const choices = row.strength === null ? [] : variants(row);
  row.medicine_id = choices.length === 1 ? choices[0].id : '';
}

function endDate(row) {
  const date = endsOn(row.start_date, row.days_of_supply);
  return date ? formatDate(date) : '—';
}

const isWrong = (index, field) => Boolean(props.errors[`items.${index}.${field}`]);
const control = (index, field) => [CONTROL, isWrong(index, field) ? 'border-2 border-red-800' : 'border-slate-500'];

/** Each problem once. They name their medicine. */
const messages = computed(() =>
  unique(
    Object.entries(props.errors)
      .filter(([field]) => field === 'items' || field.startsWith('items.'))
      .map(([, found]) => found[0]),
  ),
);
</script>
