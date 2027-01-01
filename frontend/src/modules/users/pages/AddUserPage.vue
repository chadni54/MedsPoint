<template>
  <RouterLink :to="{ name: 'users' }" class="text-link text-sm">← Users and roles</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Add user</h1>
  <p class="mt-1 text-sm text-slate-600">For staff who work in the admin panel. Riders are added in Riders.</p>
  <UserForm />
</template>

<script setup>
import UserForm from '@/modules/users/components/UserForm.vue';
</script>
