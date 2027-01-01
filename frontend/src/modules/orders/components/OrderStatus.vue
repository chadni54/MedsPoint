<template>
  <span class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="look.style">
    <component :is="look.icon" v-if="look.icon" class="h-3.5 w-3.5" aria-hidden="true" />{{ look.label ?? STATUSES[status] }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { CheckIcon, ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { STATUSES } from '@/modules/orders/labels';

const GREY = { style: 'border-transparent bg-slate-200 text-slate-800' };
const DARK = { style: 'border-transparent bg-slate-700 text-white' };
const DONE = { style: 'border-transparent bg-brand-600 text-white', icon: CheckIcon };
const WARNING = { style: 'border-red-800 bg-white text-red-800', icon: ExclamationTriangleIcon };
const LOOKS = {
  out_for_delivery: DARK,
  delivered: DONE,
  failed: WARNING,
  in_stock: { ...GREY, label: 'In stock' },
  not_enough_stock: { ...WARNING, label: 'Not enough stock' },
  to_pack: { ...GREY, label: 'To pack' },
  ready: { ...GREY, label: 'Ready' },
  dispensed: { ...DONE, label: 'Dispensed' },
};

const props = defineProps({
  // The status of an order, or "in_stock", "not_enough_stock", "dispensed", or the "to_pack" or "ready" of a package.
  status: { type: String, required: true },
});
const look = computed(() => LOOKS[props.status] ?? GREY);
</script>
