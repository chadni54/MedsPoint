<template>
  <AuthHeading title="Forgot password?">Enter your email and we'll send you a reset link.</AuthHeading>
  <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
    <FormInput
      v-model="email"
      label="Email"
      type="email"
      autocomplete="username"
      placeholder="name@example.com"
      :error="errors.email?.[0] || message"
    />
    <button type="submit" class="btn-primary h-12 w-full" :disabled="loading">{{ loading ? 'Sending…' : 'Send reset link' }}</button>
  </form>
  <BackToLogin />
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import FormInput from '@/components/ui/FormInput.vue';
import AuthHeading from '@/modules/authentication/components/AuthHeading.vue';
import BackToLogin from '@/modules/authentication/components/BackToLogin.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
const router = useRouter();
const email = ref('');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  await authStore.requestResetLink(email.value.trim());
  await router.push({ name: 'reset-link-sent' });
});
</script>
