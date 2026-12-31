<template>
  <header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-6">
      <RouterLink :to="{ name: 'dashboard' }" class="flex items-center gap-2 text-lg font-semibold">
        <img src="/favicon.svg" alt="" class="h-8 w-8" />
        MedsPoint
      </RouterLink>
      <div class="flex items-center gap-5 text-sm">
        <p v-if="error" role="alert" class="text-red-800">{{ error }}</p>
        <p v-if="authStore.user" class="text-right leading-tight">
          <span class="block font-medium">{{ authStore.user.full_name }}</span>
          <span class="text-slate-600">{{ authStore.user.user_type.name }}</span>
        </p>
        <button type="button" class="text-link cursor-pointer font-medium" @click="logout">Logout</button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
const router = useRouter();
const error = ref('');

async function logout() {
  error.value = '';
  try {
    await authStore.logout();
    await router.push({ name: 'login' });
  } catch {
    // Do not pretend: the session is still open on the server.
    error.value = 'You are still signed in. Please try again.';
  }
}
</script>
