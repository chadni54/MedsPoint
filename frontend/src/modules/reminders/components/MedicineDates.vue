<template>
  <fieldset class="min-w-0">
    <legend class="text-sm font-semibold text-slate-800">Medicines *</legend>
    <div class="card mt-1.5 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col"><span class="sr-only">Include</span></th>
            <th v-for="column in ['Medicine', 'Start date', 'Days of supply', 'Ends on']" :key="column" scope="col">{{ column }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.medicine_id">
            <td class="pt-6!"><input v-model="row.is_chosen" type="checkbox" class="h-4.5 w-4.5 accent-brand-600" :aria-label="`Include ${row.label}`" /></td>
            <td class="pt-5.5!">{{ row.label }}</td>
            <td>
              <input v-model="row.start_date" type="date" min="2000-01-01" max="2099-12-31" :disabled="!row.is_chosen" :class="control(row, 'start_date')" :aria-label="`Start date of ${row.label}`" :aria-invalid="isWrong(row, 'start_date')" />
            </td>
            <td>
              <input v-model="row.days_of_supply" inputmode="numeric" autocomplete="off" maxlength="3" :disabled="!row.is_chosen" class="max-w-24" :class="control(row, 'days_of_supply')" :aria-label="`Days of supply of ${row.label}`" :aria-invalid="isWrong(row, 'days_of_supply')" />
            </td>
            <td class="pt-5.5! whitespace-nowrap">{{ endDate(row) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <FieldError v-for="message in messages" :key="message" :message="message" />
    <p class="mt-2 text-sm text-slate-600">
      Start date and days come from the prescription. Staff can correct them. Medicines that end within the same 7 days go in one reminder. Others get their own.
    </p>
  </fieldset>
</template>

<script>
/** A medicine of the form endpoint or of a saved reminder. */
export const medicineRow = (medicine, isChosen = true) => ({
  medicine_id: medicine.medicine_id,
  label: medicine.label,
  start_date: medicine.start_date ?? '',
  days_of_supply: medicine.days_of_supply ? String(medicine.days_of_supply) : '',
  is_chosen: isChosen,
});
/** As the server wants them: only the ticked ones, in this order. */
export const medicinesOf = (rows) =>
  rows
    .filter((row) => row.is_chosen)
    .map((row) => ({ medicine_id: row.medicine_id, start_date: row.start_date || null, days_of_supply: row.days_of_supply.trim() || null }));
</script>

<script setup>
import { computed } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';
import { endsOn } from '@/modules/orders/labels';
import { formatDate } from '@/utils/format';

const CONTROL = 'block h-11 w-full rounded-md border bg-white px-2.5 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600 disabled:bg-slate-100';

const props = defineProps({ errors: { type: Object, required: true } });
const rows = defineModel({ type: Array, required: true });

// The server counts only the ticked rows.
const positions = computed(() => rows.value.filter((row) => row.is_chosen).map((row) => row.medicine_id));
const isWrong = (row, field) => row.is_chosen && Boolean(props.errors[`medicines.${positions.value.indexOf(row.medicine_id)}.${field}`]);
const control = (row, field) => [CONTROL, isWrong(row, field) ? 'border-2 border-red-800' : 'border-slate-500'];

function endDate(row) {
  const date = endsOn(row.start_date, row.days_of_supply);
  return date ? formatDate(date) : '—';
}

/** Each problem once. They name their medicine. */
const messages = computed(() => [
  ...new Set(
    Object.entries(props.errors)
      .filter(([field]) => field === 'medicines' || field.startsWith('medicines.'))
      .map(([, found]) => found[0]),
  ),
]);
</script>
