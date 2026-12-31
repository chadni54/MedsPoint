<template>
  <header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
      <RouterLink :to="{ name: 'home' }" class="flex items-center gap-2 text-lg font-semibold">
        <img src="/favicon.svg" alt="" class="h-8 w-8" />
        MedsPoint
      </RouterLink>

      <nav class="flex items-center gap-4 text-sm font-medium">
        <template v-if="authStore.isAuthenticated">
          <RouterLink :to="{ name: 'account' }" class="hover:text-brand-600">My account</RouterLink>
          <button type="button" class="cursor-pointer hover:text-brand-600" @click="logout">Log out</button>
        </template>
        <template v-else>
          <RouterLink :to="{ name: 'login' }" class="hover:text-brand-600">Log in</RouterLink>
          <RouterLink :to="{ name: 'register' }" class="btn-primary">Register</RouterLink>
        </template>
      </nav>
    </div>
  </header>
</template>

<script setup>
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
const router = useRouter();

async function logout() {
  // The local session is cleared even if the API call fails.
  await authStore.logout().catch(() => {});
  await router.push({ name: 'home' });
}
</script>
