<template>
  <form ref="formElement" class="card p-6" novalidate aria-labelledby="password-heading" @submit.prevent="save">
    <h2 id="password-heading" class="font-semibold">Change password</h2>
    <p class="mt-1 text-sm text-slate-600">
      Use at least 8 characters, different from your old password. You will be signed out in your other browsers.
    </p>
    <ErrorBox v-if="message" class="mt-4">{{ message }}</ErrorBox>
    <!-- Tells password managers which account the new password belongs to. -->
    <input type="text" name="username" autocomplete="username" :value="authStore.user?.email" hidden readonly />
    <div class="mt-4 space-y-5">
      <FormInput
        v-model="form.current_password"
        label="Current password"
        type="password"
        autocomplete="current-password"
        :error="errors.current_password?.[0]"
      />
      <FormInput v-model="form.password" label="New password" type="password" autocomplete="new-password" :error="errors.password?.[0]" />
      <FormInput
        v-model="form.password_confirmation"
        label="Confirm new password"
        type="password"
        autocomplete="new-password"
        :error="errors.password_confirmation?.[0]"
      />
    </div>
    <button type="submit" class="btn-primary mt-6" :disabled="loading">{{ loading ? 'Saving…' : 'Change password' }}</button>
  </form>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { authService } from '@/modules/authentication/services/authService';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { useFlashStore } from '@/stores/flash';

const EMPTY = { current_password: '', password: '', password_confirmation: '' };
const authStore = useAuthStore();
const flash = useFlashStore();
const formElement = ref(null);
const form = reactive({ ...EMPTY });

const { errors, message, loading, submit } = useFormSubmit(async () => {
  flash.clear();
  await authService.changePassword({ ...form });
  Object.assign(form, EMPTY);
  flash.show('Password changed', 'Your other browsers have been signed out.');
});

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
