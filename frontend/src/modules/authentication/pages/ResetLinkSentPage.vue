<template>
  <AuthHeading title="Check your email">
    If an account exists for <span class="font-medium break-words text-slate-900">{{ authStore.resetEmail }}</span>, we have
    sent a password reset link to it.
  </AuthHeading>
  <p class="mt-6 text-center">
    <button type="button" class="text-link cursor-pointer text-sm font-semibold disabled:cursor-default disabled:no-underline disabled:opacity-70" :disabled="loading || wait > 0" @click="submit">
      {{ wait > 0 ? `Didn't get it? Resend link in ${wait}s` : "Didn't get it? Resend link" }}
    </button>
  </p>
  <p v-if="sentAgain" role="status" class="mt-3 text-center text-sm text-slate-600">We have sent another link. Only the newest one works.</p>
  <div class="flex justify-center"><FieldError :message="message" /></div>
  <BackToLogin />
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';
import AuthHeading from '@/modules/authentication/components/AuthHeading.vue';
import BackToLogin from '@/modules/authentication/components/BackToLogin.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const RESEND_SECONDS = 60;
const authStore = useAuthStore();
const sentAgain = ref(false);
const wait = ref(RESEND_SECONDS);

const timer = setInterval(() => {
  if (wait.value > 0) wait.value -= 1;
}, 1000);
onBeforeUnmount(() => clearInterval(timer));

const { message, loading, submit } = useFormSubmit(async () => {
  sentAgain.value = false;
  await authStore.requestResetLink(authStore.resetEmail);
  sentAgain.value = true;
  wait.value = RESEND_SECONDS;
});
</script>
