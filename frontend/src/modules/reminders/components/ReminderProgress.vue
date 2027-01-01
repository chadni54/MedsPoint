<template>
  <ProgressSteps :steps="steps" />
</template>

<script setup>
import { computed } from 'vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { todayInUk } from '@/modules/gp-requests/labels';
import { CLOSE_REASONS, FAILURES, REPLY_CHANNELS, countDays, dateAndTime, reminderName, statusLabel } from '@/modules/reminders/labels';
import { formatDate, formatDateTime, formatDayOf } from '@/utils/format';

const props = defineProps({ reminder: { type: Object, required: true } });

const join = (...parts) => parts.filter(Boolean).join(' · ');

const messageSteps = computed(() => {
  const { status, is_being_sent: isBeingSent, last_sent_at: sentAt, next_reminder: next, failure_reason: reason, messages } = props.reminder;
  const steps = [];

  if (sentAt) steps.push({ title: 'Reminder sent', state: 'done', text: `${formatDateTime(sentAt)} · Email` });
  if (isBeingSent) steps.push({ title: 'Sending the email', state: 'open', text: 'Waiting for the mail server' });
  else if (status === 'failed') {
    const failedAt = messages.findLast(({ result }) => result === 'failed')?.finished_at;
    steps.push({ title: statusLabel(props.reminder), state: 'failed', text: failedAt ? formatDateTime(failedAt) : (FAILURES[reason] ?? '') });
  } else if (!sentAt && status === 'scheduled') {
    steps.push({ title: 'First reminder', state: 'open', text: next ? `Email on ${dateAndTime(next)}` : 'Not planned' });
  } else if (!sentAt && status === 'waiting_delivery') {
    steps.push({ title: 'First reminder', state: 'open', text: 'The dates are set after the delivery' });
  }
  return steps;
});

const replyStep = computed(() => {
  const reminder = props.reminder;
  const reply = join(
    reminder.replied_at && formatDayOf(reminder.replied_at),
    REPLY_CHANNELS[reminder.reply_channel],
    reminder.reply_recorded_by,
  );

  if (reminder.status === 'confirmed') {
    return reminder.replied_at
      ? { title: 'Patient confirmed', state: 'done', text: reply }
      : { title: 'Patient ordered', state: 'done', text: formatDayOf(reminder.confirmed_at) };
  }
  if (reminder.status === 'closed') return { title: 'Closed', state: 'done', text: join(CLOSE_REASONS[reminder.close_reason], reply) };
  if (reminder.status === 'no_reply') return { title: 'No reply', state: 'failed', text: 'Call the patient, then record the reply' };
  if (reminder.next_reminder && reminder.status !== 'scheduled') {
    const { send_date: date } = reminder.next_reminder;
    const number = reminder.times.filter((time) => time.status !== 'stopped').findIndex((time) => time.send_date === date);
    return { title: 'Patient reply', state: 'open', text: `${reminderName(number)} on ${formatDate(date)}` };
  }
  return {
    title: 'Patient reply',
    state: 'open',
    text: reminder.status === 'sent' ? `Staff call ${countDays(reminder.staff_call_days)} after the last message` : 'Not started',
  };
});

const nextSteps = computed(() => {
  const { status, gp_request: request, next_order: order } = props.reminder;
  if (status === 'closed') return [];

  return [
    request
      ? { title: 'GP request created', state: 'done', text: request.request_code }
      : { title: 'GP request', state: 'open', text: order ? 'Not needed' : status === 'confirmed' ? 'Staff create it from this reminder' : 'Created after the patient confirms' },
    order ? { title: 'Next order entered', state: 'done', text: order.order_code } : { title: 'Next delivery', state: 'open', text: 'A new reminder is set' },
  ];
});

const steps = computed(() => {
  const { medicine_start_date: start } = props.reminder;
  return [
    ...(start ? [{ title: start > todayInUk() ? 'Medicine starts' : 'Medicine started', state: start > todayInUk() ? 'open' : 'done', text: formatDate(start) }] : []),
    ...messageSteps.value,
    replyStep.value,
    ...nextSteps.value,
  ];
});
</script>
