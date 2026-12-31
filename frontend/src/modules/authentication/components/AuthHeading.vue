<template>
  <h1 class="text-3xl font-bold tracking-tight text-slate-900">{{ title }}</h1>
  <p class="mt-2 text-slate-600"><slot /></p>
</template>

<script setup>
defineProps({ title: { type: String, required: true } });
</script>
