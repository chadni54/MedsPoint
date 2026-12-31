<template>
  <p v-if="authStore.sessionEnded" role="status" class="mb-6 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
    You have been signed out. Please log in again.
  </p>
  <p v-if="authStore.serverUnreachable" role="alert" class="mb-6 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900">
    We could not check whether you are signed in.
    <button type="button" class="text-link cursor-pointer font-semibold" @click="retry">Try again</button>
  </p>
  <AuthHeading title="Admin log in">Sign in to the MedsPoint admin panel.</AuthHeading>
  <form class="mt-6 space-y-5" novalidate @submit.prevent="submit">
    <FormInput
      v-model="form.email"
      label="Email"
      type="email"
      autocomplete="username"
      placeholder="name@example.com"
      :invalid="wrongDetails"
      :describedby="wrongDetails ? 'sign-in-error' : undefined"
      :error="errors.email?.[0]"
    />
    <div>
      <FormInput
        v-model="form.password"
        label="Password"
        type="password"
        autocomplete="current-password"
        placeholder="Enter password"
        :invalid="wrongDetails"
        :describedby="wrongDetails ? 'sign-in-error' : undefined"
        :error="errors.password?.[0]"
      >
        <template #aside>
          <RouterLink :to="{ name: 'forgot-password' }" class="text-link text-sm">Forgot password?</RouterLink>
        </template>
      </FormInput>
      <FieldError id="sign-in-error" :message="message" />
    </div>
    <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm">
      <input v-model="form.remember" type="checkbox" class="h-4.5 w-4.5 accent-brand-600" />
      Remember me
    </label>
    <button type="submit" class="btn-primary h-12 w-full" :disabled="loading">{{ loading ? 'Logging in…' : 'Log in' }}</button>
  </form>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import AuthHeading from '@/modules/authentication/components/AuthHeading.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { localRedirect } from '@/utils/localRedirect';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const authStore = useAuthStore();
const route = useRoute();
const router = useRouter();
const form = reactive({ email: '', password: '', remember: false });

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  await authStore.login(form);
  await router.push(localRedirect(route));
});

/** A reload asks the server again, and goes on to the page first asked for if signed in. */
function retry() {
  window.location.reload();
}

const wrongDetails = computed(() => code.value === 'INVALID_CREDENTIALS');
</script>
