<template>
  <section class="py-16 text-center">
    <h1 class="text-4xl font-bold tracking-tight">Welcome to MedsPoint</h1>
    <p class="mt-4 text-slate-600">The website is set up and ready to build on.</p>
    <p class="mt-8 inline-block rounded-full bg-brand-50 px-4 py-1.5 text-sm text-brand-700" role="status">
      API: {{ status }}
    </p>
  </section>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { healthService } from '@/services/healthService';

const status = ref('checking…');

onMounted(async () => {
  try {
    await healthService.check();
    status.value = 'connected';
  } catch (error) {
    status.value = error.message;
  }
});
</script>
