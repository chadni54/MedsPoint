<template>
  <form ref="formElement" class="card p-6" novalidate aria-labelledby="profile-heading" @submit.prevent="save">
    <h2 id="profile-heading" class="font-semibold">My profile</h2>
    <ErrorBox v-if="message" class="mt-4">{{ message }}</ErrorBox>
    <div class="mt-4 space-y-5">
      <FormInput v-model="form.full_name" label="Full name *" autocomplete="name" maxlength="120" :error="errors.full_name?.[0]" />
      <FormInput v-model="form.phone" label="Phone" type="tel" autocomplete="tel" maxlength="20" placeholder="Optional" :error="errors.phone?.[0]" />
    </div>
    <dl class="mt-5 grid gap-5 text-sm sm:grid-cols-2">
      <div>
        <dt class="font-semibold text-slate-800">Email</dt>
        <dd class="mt-1 break-words">{{ authStore.user?.email }}</dd>
      </div>
      <div>
        <dt class="font-semibold text-slate-800">User type</dt>
        <dd class="mt-1">{{ authStore.user?.user_type.name }}</dd>
      </div>
    </dl>
    <p class="mt-3 text-sm text-slate-600">Only an Administrator can change your email or user type.</p>
    <button type="submit" class="btn-primary mt-6" :disabled="loading">{{ loading ? 'Saving…' : 'Save changes' }}</button>
  </form>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { useFlashStore } from '@/stores/flash';

const authStore = useAuthStore();
const flash = useFlashStore();
const formElement = ref(null);
const savedValues = () => ({ full_name: authStore.user.full_name, phone: authStore.user.phone ?? '' });
const form = reactive(savedValues());

const { errors, message, loading, submit } = useFormSubmit(async () => {
  flash.clear();
  await authStore.updateProfile({ ...form });
  Object.assign(form, savedValues());
  flash.show('Profile saved');
});

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
