<template>
  <fieldset class="min-w-0">
    <legend class="text-sm font-semibold text-slate-800">{{ label }}</legend>
    <div v-for="(row, index) in rows" :key="row.key" class="mt-3">
      <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
        <span class="w-36">{{ reminderName(firstNumber + index) }}</span>
        <input
          v-model="row.days_before"
          inputmode="numeric"
          autocomplete="off"
          maxlength="3"
          class="w-20"
          :class="control(index, 'days_before')"
          :aria-label="`${reminderName(firstNumber + index)}, days before`"
          :aria-invalid="Boolean(errorOf(index, 'days_before'))"
        />
        <span>days before, at</span>
        <input
          v-model="row.send_time"
          type="time"
          min="08:00"
          max="20:00"
          class="w-32"
          :class="control(index, 'send_time')"
          :aria-label="`${reminderName(firstNumber + index)}, time`"
          :aria-invalid="Boolean(errorOf(index, 'send_time'))"
        />
        <button v-if="rows.length > min" type="button" class="text-link cursor-pointer" :aria-label="`Remove ${reminderName(firstNumber + index).toLowerCase()}`" @click="rows.splice(index, 1)">Remove</button>
      </div>
      <FieldError :message="errorOf(index, 'days_before')" />
      <FieldError :message="errorOf(index, 'send_time')" />
    </div>
    <FieldError :message="errors.times?.[0]" />
    <button v-if="rows.length < MAX" type="button" class="btn-outline mt-3" @click="rows.push(timeRow({ days_before: '', send_time: '' }))">+ Add another reminder</button>
    <p class="mt-3 text-sm text-slate-600">
      Later reminders stop when the patient orders or replies. Two reminders cannot have the same days before. Times are from 08:00 to 20:00, UK time.
    </p>
  </fieldset>
</template>

<script>
let nextKey = 0;

/** The key keeps each row's fields with it when another row is removed. */
export const timeRow = ({ days_before: days, send_time: time }) => ({ key: ++nextKey, days_before: String(days), send_time: time ?? '' });
/** As the server wants them: an empty field is null. */
export const timesOf = (rows) => rows.map((row) => ({ days_before: row.days_before.trim() || null, send_time: row.send_time || null }));
</script>

<script setup>
import FieldError from '@/components/ui/FieldError.vue';
import { reminderName } from '@/modules/reminders/labels';

const MAX = 10;
const CONTROL = 'h-11 rounded-md border bg-white px-3 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600';

const props = defineProps({
  label: { type: String, default: 'Reminders *' },
  errors: { type: Object, required: true },
  min: { type: Number, default: 1 },
  // How many messages went before these.
  firstNumber: { type: Number, default: 0 },
});
const rows = defineModel({ type: Array, required: true });

const errorOf = (index, field) => props.errors[`times.${index}.${field}`]?.[0] ?? '';
const control = (index, field) => [CONTROL, errorOf(index, field) ? 'border-2 border-red-800' : 'border-slate-500'];
</script>
