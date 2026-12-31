<template>
  <AdminHeader />
  <main class="mx-auto max-w-7xl px-6 py-10">
    <RouterView />
  </main>
</template>

<script setup>
import AdminHeader from '@/components/layout/AdminHeader.vue';
</script>
