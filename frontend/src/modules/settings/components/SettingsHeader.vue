<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Settings</h1>
      <p class="mt-1 text-sm text-slate-600">The lists and rules that all staff use.</p>
    </div>
    <slot />
  </header>
  <ListTabs label="Settings" :tabs="TABS" :open="open" :counts="total === null ? null : { 'gp-surgeries': total }" @open="(tab) => router.push({ name: tab })" />
</template>

<script setup>
import { useRouter } from 'vue-router';
import ListTabs from '@/components/ui/ListTabs.vue';

defineProps({
  // The name of a route.
  open: { type: String, required: true },
  // All GP surgeries, or null when they are not loaded.
  total: { type: Number, default: null },
});

const TABS = { 'gp-surgeries': 'GP surgeries', 'message-settings': 'Messages to patients' };
const router = useRouter();
</script>
