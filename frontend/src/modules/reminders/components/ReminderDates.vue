<template>
  <section class="card p-5 text-sm" aria-live="polite">
    <template v-if="preview?.reminders.length && !hasErrors">
      <div v-for="(reminder, number) in preview.reminders" :key="reminder.medicine_end_date" :class="number && 'mt-5 border-t border-slate-200 pt-5'">
        <p v-if="preview.reminders.length > 1" class="mb-2 font-semibold">{{ reminder.medicines.map((position) => labels[position]).join(', ') }}</p>
        <p v-if="reminder.is_too_late" class="font-medium text-red-800">This medicine ends before a message could go. Call the patient, or leave it out.</p>
        <template v-else>
          <p class="text-slate-600">{{ firstLabel }}</p>
          <p class="mt-1 text-2xl font-semibold">{{ formatDate(going(reminder)[0].sends_on) }}</p>
          <p class="mt-1 break-words">By email{{ going(reminder)[0].send_time ? ` at ${going(reminder)[0].send_time}` : '' }}{{ email ? ` to ${email}` : '' }}</p>
          <ul class="mt-3 space-y-1 empty:hidden">
            <li v-for="(time, index) in going(reminder).slice(1)" :key="time.days_before">{{ reminderName(index + 1) }}: {{ formatDate(time.sends_on) }}, {{ countDays(time.days_before) }} left</li>
          </ul>
          <p v-if="reminder.times.some((time) => time.date_passed)" class="mt-3 flex items-start gap-1 font-medium text-red-800">
            <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />{{ passedText(reminder) }}
          </p>
        </template>
      </div>
      <slot />
    </template>
    <p v-else-if="hasErrors" class="text-slate-600">Correct the marked fields to see the date.</p>
    <p v-else-if="message" class="font-medium text-red-800">{{ message }}</p>
    <p v-else class="text-slate-600">{{ preview ? 'A supply for 1 day gets no reminder.' : emptyText }}</p>
  </section>
</template>

<script setup>
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { countDays, reminderName } from '@/modules/reminders/labels';
import { formatDate } from '@/utils/format';

defineProps({
  // The answer of the preview endpoint.
  preview: { type: Object, default: null },
  hasErrors: { type: Boolean, default: false },
  message: { type: String, default: '' },
  // The names of the medicines, in the order that was sent.
  labels: { type: Array, default: () => [] },
  email: { type: String, default: '' },
  firstLabel: { type: String, default: 'First reminder will be sent on' },
  emptyText: { type: String, default: 'Select a medicine to see the date.' },
});

const going = (reminder) => reminder.times.filter((time) => time.sends_on);
const passedText = (reminder) =>
  reminder.times.some((time) => time.date_passed && time.sends_on)
    ? 'This send date has already passed. The message will go at the next send time.'
    : 'A send date has already passed. That message does not go, because a later one follows.';
</script>
