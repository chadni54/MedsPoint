<template>
  <div class="bg-white lg:flex">
    <AdminSidebar />
    <div class="min-w-0 flex-1">
      <AdminHeader />
      <main class="mx-auto max-w-7xl px-6 py-8">
        <FlashMessage />
        <RouterView v-if="isAllowed" />
        <section v-else class="py-16 text-center">
          <h1 class="text-2xl font-semibold">You do not have access to this page.</h1>
          <RouterLink :to="{ name: 'dashboard' }" class="btn-primary mt-6">Back to dashboard</RouterLink>
        </section>
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import AdminHeader from '@/components/layout/AdminHeader.vue';
import AdminSidebar from '@/components/layout/AdminSidebar.vue';
import FlashMessage from '@/components/ui/FlashMessage.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const route = useRoute();
const authStore = useAuthStore();

// Only for clarity: the server refuses the requests of these pages as well.
const isAllowed = computed(() => !route.meta.permission || authStore.can(route.meta.permission));
</script>
