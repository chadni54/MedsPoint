<template>
  <h1 class="text-xl font-semibold">Create your account</h1>
  <form class="mt-5 space-y-4" @submit.prevent="submit">
    <p v-if="message" role="alert" class="text-sm text-red-600">{{ message }}</p>
    <FormInput v-model="form.name" label="Name" autocomplete="name" required :error="errors.name?.[0]" />
    <FormInput v-model="form.email" label="Email" type="email" autocomplete="email" required :error="errors.email?.[0]" />
    <FormInput v-model="form.password" label="Password" type="password" autocomplete="new-password" minlength="8" required :error="errors.password?.[0]" />
    <FormInput v-model="form.password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
    <button type="submit" class="btn-primary w-full" :disabled="loading">{{ loading ? 'Creating…' : 'Register' }}</button>
  </form>
  <p class="mt-5 text-center text-sm text-slate-600">
    Already registered?
    <RouterLink :to="{ name: 'login', query: $route.query }" class="font-medium text-brand-600 hover:underline">Log in</RouterLink>
  </p>
</template>

<script setup>
import FormInput from '@/components/ui/FormInput.vue';
import { useAuthForm } from '@/composables/useAuthForm';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const { form, errors, message, loading, submit } = useAuthForm(
  { name: '', email: '', password: '', password_confirmation: '' },
  useAuthStore().register,
);
</script>
