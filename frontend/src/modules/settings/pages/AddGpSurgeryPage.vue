<template>
  <RouterLink :to="{ name: 'gp-surgeries' }" class="text-link text-sm">← Settings</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Add GP surgery</h1>
  <p class="mt-1 text-sm text-slate-600">Staff can choose it for patients and GP requests. You can add more GPs after saving.</p>
  <GpSurgeryForm />
</template>

<script setup>
import GpSurgeryForm from '@/modules/settings/components/GpSurgeryForm.vue';
</script>
