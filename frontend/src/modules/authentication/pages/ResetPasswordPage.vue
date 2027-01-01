<template>
  <p v-if="checking" role="status" class="text-center text-slate-600">Checking your link…</p>

  <template v-else-if="linkRefused">
    <AuthHeading title="Link expired">{{ isInvite ? 'This link no longer works. Ask an Administrator for a new one.' : 'This link no longer works. Request a new one.' }}</AuthHeading>
    <RouterLink v-if="!isInvite" :to="{ name: 'forgot-password' }" class="btn-primary mt-6 h-12 w-full">Request a new link</RouterLink>
    <BackToLogin />
  </template>

  <template v-else>
    <AuthHeading v-if="isInvite" title="Choose your password">Use at least 8 characters. Then log in with your email address and this password.</AuthHeading>
    <AuthHeading v-else title="Create new password">Use at least 8 characters, different from your old password.</AuthHeading>
    <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
      <FormInput
        v-model="form.password"
        label="New password"
        type="password"
        autocomplete="new-password"
        placeholder="Enter new password"
        :error="errors.password?.[0]"
      />
      <FormInput
        v-model="form.password_confirmation"
        label="Confirm password"
        type="password"
        autocomplete="new-password"
        placeholder="Re-enter new password"
        :error="errors.password_confirmation?.[0] || message"
      />
      <button type="submit" class="btn-primary h-12 w-full" :disabled="loading">{{ loading ? 'Saving…' : isInvite ? 'Save password' : 'Reset password' }}</button>
    </form>
    <BackToLogin />
  </template>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FormInput from '@/components/ui/FormInput.vue';
import AuthHeading from '@/modules/authentication/components/AuthHeading.vue';
import BackToLogin from '@/modules/authentication/components/BackToLogin.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { authService } from '@/modules/authentication/services/authService';

// Also opened from the email to a new user, who has no password yet.
const props = defineProps({ isInvite: { type: Boolean, default: false } });

const LINK_INVALID = 'LINK_INVALID';
const route = useRoute();
const router = useRouter();
const pageName = route.name;
const form = reactive({ password: '', password_confirmation: '' });
const checking = ref(true);
const refused = ref(false);

// The token is after "#", which browsers do not send to servers.
const token = computed(() => new URLSearchParams(route.hash.slice(1)).get('token') || '');

const { errors, message, code, loading, submit, clear } = useFormSubmit(async () => {
  const payload = { token: token.value, ...form };
  await (props.isInvite ? authService.acceptInvite(payload) : authService.resetPassword(payload));
  // replace: the Back button must not return to the used link.
  await router.replace({ name: 'password-updated' });
});

const linkRefused = computed(() => refused.value || code.value === LINK_INVALID);

async function check() {
  clear();
  Object.assign(form, { password: '', password_confirmation: '' });
  checking.value = true;
  refused.value = !token.value;

  if (token.value) {
    // On any other error show the form: sending it checks the link again.
    const answer = props.isInvite ? authService.checkInvite(token.value) : authService.checkResetLink(token.value);
    await answer.catch((error) => {
      refused.value = error.code === LINK_INVALID;
    });
  }

  checking.value = false;
}

// Also runs when another link is opened in the same tab, which does not reload the page.
watch(
  () => route.fullPath,
  () => {
    if (route.name === pageName) check();
  },
  { immediate: true },
);
</script>
