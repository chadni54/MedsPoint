<template>
  <h1 class="text-2xl font-semibold">Dashboard</h1>
  <p class="mt-3 text-slate-600">You are signed in. Modules will appear here as they are built.</p>
  <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'orders', query: { tab: 'to_dispense' } }" class="btn-outline mt-5">Orders to dispense</RouterLink>
</template>

<script setup>
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
</script>
