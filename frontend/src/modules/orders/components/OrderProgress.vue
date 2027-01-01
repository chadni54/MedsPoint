<template>
  <ProgressSteps :steps="steps" />
</template>

<script setup>
import { computed } from 'vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { formatDate, formatDateTime } from '@/utils/format';

const props = defineProps({ order: { type: Object, required: true } });

const eventOf = (name) => props.order.events.find(({ event }) => event === name);
const describe = ({ created_at: time, done_by: person }) => [formatDateTime(time), person].filter(Boolean).join(' · ');

const dispensing = computed(() => {
  const { status, shortages } = props.order;
  const finished = eventOf('dispensing_finished');
  const started = eventOf('dispensing_started');

  if (finished) return { title: 'Dispensing', state: 'done', text: `Finished ${describe(finished)}` };
  if (started) return { title: 'Dispensing', state: 'done', text: `Started ${describe(started)}` };
  if (status === 'received' && shortages.length) {
    return { title: 'Waiting for stock', state: 'failed', text: shortages.map(({ medicine }) => medicine).join(', ') };
  }
  return { title: 'Dispensing', state: 'open', text: 'Staff collect and check the medicine' };
});

// The modules for riders add the time and rider of the last two steps when they are built.
const steps = computed(() => {
  const { status } = props.order;
  const packed = eventOf('packed');
  const reminder = props.order.reminders[0];
  const hasLeft = ['out_for_delivery', 'delivered', 'failed'].includes(status);

  return [
    { title: 'Order received', state: 'done', text: describe(eventOf('received')) },
    dispensing.value,
    packed ? { title: 'Packed', state: 'done', text: `${describe(packed)} · barcode attached` } : { title: 'Packed', state: 'open', text: 'A barcode is attached to the package' },
    hasLeft ? { title: 'Out for delivery', state: 'done', text: '' } : { title: 'Delivery', state: 'open', text: 'Rider assigned, then out for delivery' },
    status === 'failed'
      ? { title: 'Delivery failed', state: 'failed', text: '' }
      : { title: 'Delivered', state: status === 'delivered' ? 'done' : 'open', text: '' },
    ...(reminder?.next_reminder_on ? [{ title: 'Next reminder', state: 'open', text: formatDate(reminder.next_reminder_on) }] : []),
  ];
});
</script>
