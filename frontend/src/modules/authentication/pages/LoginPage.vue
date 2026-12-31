<template>
  <h1 class="text-xl font-semibold">Log in</h1>
  <form class="mt-5 space-y-4" @submit.prevent="submit">
    <p v-if="message" role="alert" class="text-sm text-red-600">{{ message }}</p>
    <FormInput v-model="form.email" label="Email" type="email" autocomplete="email" required :error="errors.email?.[0]" />
    <FormInput v-model="form.password" label="Password" type="password" autocomplete="current-password" required :error="errors.password?.[0]" />
    <button type="submit" class="btn-primary w-full" :disabled="loading">{{ loading ? 'Logging in…' : 'Log in' }}</button>
  </form>
  <p class="mt-5 text-center text-sm text-slate-600">
    No account?
    <RouterLink :to="{ name: 'register', query: $route.query }" class="font-medium text-brand-600 hover:underline">Register</RouterLink>
  </p>
</template>

<script setup>
import FormInput from '@/components/ui/FormInput.vue';
import { useAuthForm } from '@/composables/useAuthForm';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const { form, errors, message, loading, submit } = useAuthForm({ email: '', password: '' }, useAuthStore().login);
</script>
