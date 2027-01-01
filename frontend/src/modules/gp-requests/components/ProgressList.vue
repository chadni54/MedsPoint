<template>
  <ProgressSteps :steps="steps" />
</template>

<script setup>
import { computed } from 'vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { SEND_METHODS, SOURCES, daysWaiting, hasRejection, isDecided } from '@/modules/gp-requests/labels';
import { formatDate, formatDateTime } from '@/utils/format';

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
