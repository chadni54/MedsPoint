<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Users and roles</h1>
      <p class="mt-1 text-sm text-slate-600">Staff who can log in to the admin panel, and what each role can do.</p>
    </div>
    <slot />
  </header>
  <ListTabs label="Users and roles" :tabs="tabs" :open="open" :counts="total === null ? null : { users: total }" @open="(tab) => router.push({ name: tab })" />
</template>

<script setup>
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import ListTabs from '@/components/ui/ListTabs.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';

defineProps({
  // The name of a route.
  open: { type: String, required: true },
  // All staff users, or null while loading.
  total: { type: Number, default: null },
});

const router = useRouter();
const authStore = useAuthStore();
const tabs = computed(() => ({
  ...(authStore.can('users.manage') && { users: 'Users' }),
  ...(authStore.can('permissions.manage') && { roles: 'Roles and permissions' }),
}));
</script>
