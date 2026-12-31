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
import { formatDateTime } from '@/utils/format';

const DOTS = { done: 'border-brand-600 bg-brand-600', failed: 'border-red-800 bg-red-800', open: 'border-slate-500 bg-white' };
const SPOKEN = { done: 'done', failed: 'needs attention', open: 'not reached' };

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

// The Deliveries module adds the time and rider of the last two steps when it is built.
const steps = computed(() => {
  const { status } = props.order;
  const packed = eventOf('packed');
  const hasLeft = ['out_for_delivery', 'delivered', 'failed'].includes(status);

  return [
    { title: 'Order received', state: 'done', text: describe(eventOf('received')) },
    dispensing.value,
    packed ? { title: 'Packed', state: 'done', text: describe(packed) } : { title: 'Packed', state: 'open', text: 'Staff pack the order' },
    hasLeft ? { title: 'Out for delivery', state: 'done', text: '' } : { title: 'Delivery', state: 'open', text: 'Rider assigned, then out for delivery' },
    status === 'failed'
      ? { title: 'Delivery failed', state: 'failed', text: '' }
      : { title: 'Delivered', state: status === 'delivered' ? 'done' : 'open', text: '' },
  ];
});
</script>
