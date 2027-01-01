<template>
  <RouterLink :to="{ name: 'medicines' }" class="text-link text-sm">← Medicines</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Add medicine</h1>
  <p class="mt-1 text-sm text-slate-600">Copy the details by hand. Check that the medicine is not already in the list.</p>
  <MedicineForm />
</template>

<script setup>
import MedicineForm from '@/modules/medicines/components/MedicineForm.vue';
</script>
