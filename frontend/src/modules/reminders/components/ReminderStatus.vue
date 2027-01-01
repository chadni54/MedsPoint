<template>
  <span class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-xs font-medium whitespace-nowrap" :class="look.style">
    <component :is="look.icon" v-if="look.icon" class="h-3.5 w-3.5" aria-hidden="true" />{{ reminder.is_being_sent ? 'Sending…' : statusLabel(reminder) }}
  </span>
</template>

<script setup>
import { computed } from 'vue';
import { CheckIcon, ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { statusLabel } from '@/modules/reminders/labels';

const GREY = { style: 'border-transparent bg-slate-200 text-slate-800' };
const WARNING = { style: 'border-red-800 bg-white text-red-800', icon: ExclamationTriangleIcon };
const DONE = { style: 'border-transparent bg-brand-600 text-white', icon: CheckIcon };
const LOOKS = { failed: WARNING, no_reply: WARNING, confirmed: DONE };

const props = defineProps({ reminder: { type: Object, required: true } });

const look = computed(() => (!props.reminder.is_being_sent && LOOKS[props.reminder.status]) || GREY);
</script>
