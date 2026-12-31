<template>
  <h1 class="text-2xl font-semibold">My account</h1>
  <p class="mt-1 text-sm text-slate-600">Your details and your password.</p>
  <!-- The user is gone for a moment when the session ends and Login opens. -->
  <div v-if="authStore.user" class="mt-6 max-w-2xl space-y-6">
    <ProfileForm />
    <ChangePasswordForm />
  </div>
</template>

<script setup>
import ChangePasswordForm from '@/modules/authentication/components/ChangePasswordForm.vue';
import ProfileForm from '@/modules/authentication/components/ProfileForm.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
</script>
