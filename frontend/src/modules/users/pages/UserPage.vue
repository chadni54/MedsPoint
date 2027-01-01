<template>
  <RouterLink :to="{ name: 'users' }" class="text-link text-sm">← Users and roles</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!record && !loadError" role="status" class="mt-6 text-slate-600">Loading user…</p>
  <template v-if="record">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ user.full_name }} <GreyBadge>{{ USER_STATUSES[user.status] }}</GreyBadge></h1>
        <p class="mt-1 text-sm text-slate-600">
          {{ user.role.name }} · added on {{ formatDayOf(user.created_at) }}<template v-if="user.added_by"> by {{ user.added_by }}</template>
        </p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="user.status === 'inactive'" type="button" class="btn-primary" @click="openDialog = 'activate'">Make active</button>
        <template v-else>
          <button v-if="user.status === 'invited'" type="button" class="btn-outline" :disabled="inviting" @click="invite">Send the link again</button>
          <button type="button" class="btn-outline" @click="openDialog = 'deactivate'">Mark inactive</button>
          <RouterLink :to="{ name: 'user-edit', params: { id: user.id } }" class="btn-primary">Edit user</RouterLink>
        </template>
      </div>
    </header>
    <ErrorBox v-if="inviteError" class="mt-5">{{ inviteError }}</ErrorBox>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section class="card p-5">
        <h2 class="font-semibold">Details</h2>
        <p class="mt-3">Email address: {{ user.email }}</p>
        <p class="mt-1">Role: {{ user.role.name }}</p>
        <p class="mt-1">Account status: {{ statusText }}</p>
        <template v-if="user.status === 'invited'">
          <p v-if="record.invite_works_until" class="mt-1">The link to choose a password works until {{ formatDateTime(record.invite_works_until) }}.</p>
          <p v-else class="mt-1 text-slate-600">No link is open. A new email can take a minute. If none arrives, send the link again.</p>
        </template>
        <div v-if="user.sign_in_blocked_until" class="mt-3 flex flex-wrap items-center gap-3">
          <p class="font-medium text-red-800">Login is blocked until {{ formatDateTime(user.sign_in_blocked_until) }}, after too many wrong passwords.</p>
          <button type="button" class="btn-outline" @click="openDialog = 'unblock'">Remove the block</button>
        </div>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">What this role can use</h2>
        <p v-if="user.status === 'inactive'" class="mt-3">Nothing. An inactive user cannot log in.</p>
        <p v-else-if="record.can_use.length === 0" class="mt-3">Nothing yet. Choose modules in Roles and permissions.</p>
        <ul v-else class="mt-3 space-y-1">
          <li v-for="name in record.can_use" :key="name">{{ name }}</li>
        </ul>
      </section>
    </div>

    <ConfirmDialog v-if="openDialog === 'deactivate'" title="Mark this user inactive?" confirm-label="Mark inactive" :action="deactivate" @close="openDialog = ''">
      <p>The user cannot log in any more. Their past work stays in the records. You can make the user active again later.</p>
      <p v-if="isOwn" class="mt-2 font-medium">This is your own account. You are logged out at once.</p>
    </ConfirmDialog>
    <ConfirmDialog v-if="openDialog === 'activate'" title="Make this user active?" confirm-label="Send the link" :action="activate" @close="openDialog = ''">
      An email with a link goes to {{ user.email }}. The user can log in after choosing a new password.
    </ConfirmDialog>
    <ConfirmDialog v-if="openDialog === 'unblock'" title="Remove the login block?" confirm-label="Remove the block" :action="unblock" @close="openDialog = ''">
      Check first that it was the user who typed the wrong passwords.
    </ConfirmDialog>
  </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useRecord } from '@/composables/useRecord';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { USER_STATUSES } from '@/modules/users/labels';
import { userService } from '@/modules/users/services/userService';
import { useFlashStore } from '@/stores/flash';
import { formatDateTime, formatDayOf } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const flash = useFlashStore();
const authStore = useAuthStore();
const { record, loadError, load } = useRecord(() => props.id, async (id) => (await userService.get(id)).data.data, 'user');
const openDialog = ref('');

const user = computed(() => record.value.user);
const isOwn = computed(() => props.id === authStore.user?.id);
const statusText = computed(() => {
  const { status, status_changed_at: changedAt } = user.value;
  return status === 'inactive' && changedAt ? `Inactive since ${formatDayOf(changedAt)}` : USER_STATUSES[status];
});

async function change(request, text = '') {
  const { data } = await request;
  record.value = data.data;
  flash.show(data.message, text);
}

const sentTo = () => `An email with a link to choose a password is sent to ${user.value.email}.`;
const activate = () => change(userService.activate(props.id, user.value.version), sentTo());
const unblock = () => change(userService.unblock(props.id));
async function deactivate() {
  await change(userService.deactivate(props.id, user.value.version));
  // Logged out by now: this opens the login page.
  if (isOwn.value) await authStore.refresh();
}
const { message: inviteError, loading: inviting, submit: invite } = useFormSubmit(() => change(userService.invite(props.id), sentTo()));
</script>
