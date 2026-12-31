<template>
  <h1 class="text-2xl font-semibold">My account</h1>
  <dl v-if="authStore.user" class="mt-6 max-w-md space-y-3 rounded-2xl border border-slate-200 bg-white p-6 text-sm">
    <div>
      <dt class="text-slate-500">Name</dt>
      <dd class="font-medium">{{ authStore.user.name }}</dd>
    </div>
    <div>
      <dt class="text-slate-500">Email</dt>
      <dd class="font-medium">{{ authStore.user.email }}</dd>
    </div>
  </dl>
</template>

<script setup>
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
</script>
