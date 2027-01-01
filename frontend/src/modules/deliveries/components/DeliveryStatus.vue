<template>
  <span class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="look.style">
    <component :is="look.icon" v-if="look.icon" class="h-3.5 w-3.5" aria-hidden="true" />{{ STATUSES[status] }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { CheckIcon, ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { STATUSES } from '@/modules/deliveries/labels';

const GREY = { style: 'border-transparent bg-slate-200 text-slate-800' };
const OUTLINE = { style: 'border-slate-400 bg-white text-slate-700' };
const LOOKS = {
  out_for_delivery: { style: 'border-transparent bg-slate-700 text-white' },
  delivered: { style: 'border-transparent bg-brand-600 text-white', icon: CheckIcon },
  failed: { style: 'border-red-800 bg-white text-red-800', icon: ExclamationTriangleIcon },
  returned: OUTLINE,
  cancelled: OUTLINE,
};

const props = defineProps({ status: { type: String, required: true } });
const look = computed(() => LOOKS[props.status] ?? GREY);
</script>
