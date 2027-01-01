<template>
  <RouterLink :to="{ name: 'riders' }" class="text-link text-sm">← Riders</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Add rider</h1>
  <p class="mt-1 text-sm text-slate-600">Fields marked * are required.</p>
  <RiderForm />
</template>

<script setup>
import RiderForm from '@/modules/riders/components/RiderForm.vue';
</script>
