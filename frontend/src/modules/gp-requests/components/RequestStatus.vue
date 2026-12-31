<template>
  <span class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="look.style">
    <component :is="look.icon" v-if="look.icon" class="h-3.5 w-3.5" aria-hidden="true" />{{ look.label }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { CheckIcon, ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { STATUSES } from '@/modules/gp-requests/labels';

const GREY = { style: 'border-transparent bg-slate-200 text-slate-800' };
const WARNING = { style: 'border-red-800 bg-white text-red-800', icon: ExclamationTriangleIcon };
const DONE = { style: 'border-transparent bg-brand-600 text-white', icon: CheckIcon };
const LOOKS = { approved: DONE, email_failed: WARNING, rejected: WARNING };

const props = defineProps({
  // A request, or a medicine with only its decision as the status.
  request: { type: Object, required: true },
  sentLabel: { type: String, default: STATUSES.sent },
});

const look = computed(() => {
  const { status, is_being_sent: isBeingSent, is_review_due: isReviewDue, is_too_early: isTooEarly } = props.request;

  if (isBeingSent) return { ...GREY, label: 'Sending…' };
  if (status === 'pending' && isReviewDue) return { ...WARNING, label: 'Review due' };
  if (status === 'pending' && isTooEarly) return { ...WARNING, label: 'Too early' };
  return { ...(LOOKS[status] ?? GREY), label: status === 'sent' ? props.sentLabel : STATUSES[status] };
});
</script>
