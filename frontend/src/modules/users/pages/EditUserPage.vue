<template>
  <RouterLink :to="{ name: 'user', params: { id } }" class="text-link text-sm">← {{ user?.full_name ?? 'User' }}</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!user" role="status" class="mt-6 text-slate-600">Loading user…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">Edit user</h1>
    <p class="mt-1 text-sm text-slate-600">{{ user.full_name }} · {{ user.role.name }}</p>
    <ErrorBox v-if="user.status === 'inactive'" class="mt-6">This user is inactive. Make the user active first.</ErrorBox>
    <UserForm v-else :key="user.id" :user="user" />
  </template>
</template>

<script setup>
import { computed } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import UserForm from '@/modules/users/components/UserForm.vue';
import { userService } from '@/modules/users/services/userService';

const props = defineProps({ id: { type: String, required: true } });
const { record, loadError, load } = useRecord(() => props.id, async (id) => (await userService.get(id)).data.data, 'user');
const user = computed(() => record.value?.user);
</script>
