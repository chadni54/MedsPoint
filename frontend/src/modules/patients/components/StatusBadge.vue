<template>
  <span
    class="inline-block rounded px-2 py-0.5 text-xs font-medium"
    :class="status === 'active' ? 'bg-brand-100 text-brand-700' : 'bg-slate-200 text-slate-800'"
  >
    {{ STATUSES[status] }}
  </span>
</template>

<script setup>
import { STATUSES } from '@/modules/patients/labels';

defineProps({ status: { type: String, required: true } });
</script>
