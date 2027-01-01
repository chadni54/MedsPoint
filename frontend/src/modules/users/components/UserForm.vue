<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
        <div>
          <p class="font-semibold">{{ message || 'The user is not saved' }}</p>
          <p v-if="!message" class="font-normal">Complete the marked fields.</p>
        </div>
        <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>
      <FormInput v-model="form.full_name" label="Staff name *" autocomplete="off" maxlength="120" placeholder="First and last name" :error="errors.full_name?.[0]" />
      <FormInput v-model="form.email" label="Email address *" type="email" autocomplete="off" maxlength="254" :error="errors.email?.[0]" />
      <FormSelect v-model="form.role" label="Role *" :error="errors.role?.[0]">
        <option value="" disabled>Choose a role</option>
        <option v-for="(label, role) in ROLES" :key="role" :value="role">{{ label }}</option>
      </FormSelect>
      <FormSelect v-if="user?.status === 'active'" v-model="form.status" label="Account status *" :error="errors.status?.[0]">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </FormSelect>
      <FormInput v-else model-value="Invited" label="Account status" hint="Becomes Active when the user has chosen a password." disabled />
      <p class="text-sm text-slate-600 md:col-span-2">
        <template v-if="user">The role decides which modules and actions the user can use.</template>
        <template v-else>The user gets an email with a link to choose a password. The role decides what the user can use.</template>
      </p>
      <p v-if="user && form.email.trim().toLowerCase() !== user.email" class="text-sm text-slate-600 md:col-span-2">
        <template v-if="user.status === 'invited'">The old link stops working. A new one is sent to the new address.</template>
        <template v-else>The user is logged out everywhere. The old and the new address get an email about the change.</template>
      </p>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="user ? { name: 'user', params: { id: user.id } } : { name: 'users' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : user ? 'Save changes' : 'Save user' }}</button>
    </div>
  </form>

  <ConfirmDialog v-if="asks" title="Change your own account?" confirm-label="Save changes" :action="confirm" @close="closeQuestion">
    This is the account you are logged in with. You may be logged out, or not be able to open this page any more.
  </ConfirmDialog>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { ROLES } from '@/modules/users/labels';
import { userService } from '@/modules/users/services/userService';
import { useFlashStore } from '@/stores/flash';

// Without a user, the form adds a new one.
const props = defineProps({ user: { type: Object, default: null } });

const router = useRouter();
const flash = useFlashStore();
const authStore = useAuthStore();
const formElement = ref(null);
const asks = ref(false);
let isConfirmed = false;

const form = reactive({
  full_name: props.user?.full_name ?? '',
  email: props.user?.email ?? '',
  role: props.user?.role.code ?? '',
  // Only an active user can be changed to inactive here.
  status: props.user?.status === 'active' ? 'active' : null,
});
const { allowLeaving } = useUnsavedChanges(form);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await (props.user ? userService.update(props.user.id, { ...form, version: props.user.version }) : userService.create(form));
  const { user } = data.data;

  allowLeaving();
  flash.showOnNextPage(data.message, props.user ? '' : `An email with a link to choose a password is sent to ${user.email}.`);
  // The own name, role and menu.
  if (user.id === authStore.user?.id) await authStore.refresh();
  await router.push({ name: 'user', params: { id: user.id } });
});

const losesAccess = () =>
  props.user?.id === authStore.user.id &&
  (form.role !== props.user.role.code || form.status !== 'active' || form.email.trim().toLowerCase() !== props.user.email);

async function save() {
  if (losesAccess() && !isConfirmed) {
    asks.value = true;
    return;
  }

  isConfirmed = false;
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  else if (message.value) formElement.value?.scrollIntoView();
}

async function confirm() {
  isConfirmed = true;
}

function closeQuestion() {
  asks.value = false;
  if (isConfirmed) save();
}

function reloadPage() {
  allowLeaving();
  window.location.reload();
}
</script>
