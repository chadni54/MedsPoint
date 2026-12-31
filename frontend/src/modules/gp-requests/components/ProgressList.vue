<template>
  <section class="card p-5 text-sm">
    <h2 class="font-semibold">Progress</h2>
    <ol class="mt-4">
      <li v-for="(step, index) in steps" :key="step.title" class="relative flex gap-3 pb-4 last:pb-0">
        <span v-if="index < steps.length - 1" class="absolute top-4 bottom-0 left-1.5 w-px bg-slate-300" aria-hidden="true" />
        <span class="mt-1 h-3 w-3 shrink-0 rounded-full border" :class="DOTS[step.state]" aria-hidden="true" />
        <div :class="step.state === 'open' && 'text-slate-600'">
          <p class="font-medium" :class="step.state === 'failed' && 'text-red-800'">{{ step.title }}<span class="sr-only">, {{ SPOKEN[step.state] }}</span></p>
          <p class="break-words text-slate-600">{{ step.text }}</p>
        </div>
      </li>
    </ol>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { SEND_METHODS, SOURCES, daysWaiting, hasRejection, isDecided } from '@/modules/gp-requests/labels';
import { formatDate, formatDateTime } from '@/utils/format';

const DOTS = { done: 'border-brand-600 bg-brand-600', failed: 'border-red-800 bg-red-800', open: 'border-slate-500 bg-white' };
const SPOKEN = { done: 'done', failed: 'needs attention', open: 'not reached' };
const DECISIONS = { approved: 'GP approved', partly_approved: 'GP partly approved', rejected: 'GP rejected' };

const props = defineProps({ request: { type: Object, required: true } });

const join = (...parts) => parts.filter(Boolean).join(' · ');

const sendStep = computed(() => {
  const { status, is_being_sent: isBeingSent, last_send: send, sent_on: sentOn } = props.request;

  if (isBeingSent) return { title: 'Sending to GP', state: 'open', text: `Started ${formatDateTime(send.created_at)}` };
  if (status === 'pending') return { title: 'Sent to GP', state: 'open', text: 'Not sent yet' };
  if (status === 'email_failed') {
    return { title: 'Email to GP failed', state: 'failed', text: join(formatDateTime(send.finished_at), send.to_email) };
  }
  // Staff enter only a date for the portal.
  const time = send.method === 'gp_portal' ? formatDate(sentOn) : formatDateTime(send.finished_at);
  return { title: 'Sent to GP', state: 'done', text: join(time, SEND_METHODS[send.method], send.sent_by) };
});

const laterSteps = computed(() => {
  const request = props.request;

  if (!isDecided(request)) {
    return [
      { title: 'GP decision', state: 'open', text: request.status === 'sent' ? `Waiting for ${daysWaiting(request.days_waiting)}` : 'Not started' },
      { title: 'Prescription in RXWeb', state: 'open', text: 'Staff check RXWeb after approval' },
      { title: 'Order entered', state: 'open', text: 'Delivery flow starts' },
    ];
  }

  const steps = [
    {
      title: DECISIONS[request.status],
      state: request.status === 'rejected' ? 'failed' : 'done',
      text: `${formatDate(request.reply_date)} · recorded by ${request.decided_by}`,
    },
  ];
  if (hasRejection(request)) {
    steps.push(
      request.patient_told_at
        ? { title: 'Patient told', state: 'done', text: join(formatDateTime(request.patient_told_at), request.patient_told_by) }
        : { title: 'Patient told', state: 'open', text: 'Not done yet' },
    );
  }
  if (request.order) steps.push({ title: 'Order entered', state: 'done', text: request.order.order_code });
  else if (request.status !== 'rejected') steps.push({ title: 'Enter order', state: 'open', text: 'When the prescription arrives in RXWeb' });
  return steps;
});

const steps = computed(() => [
  { title: 'Order received', state: 'done', text: join(formatDateTime(props.request.requested_at), SOURCES[props.request.source]) },
  sendStep.value,
  ...laterSteps.value,
]);
</script>
