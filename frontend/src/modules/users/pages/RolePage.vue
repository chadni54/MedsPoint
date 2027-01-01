<template>
  <RouterLink :to="{ name: 'roles' }" class="text-link text-sm">← Roles and permissions</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!role" role="status" class="mt-6 text-slate-600">Loading permissions…</p>
  <PermissionForm v-else :key="`${role.code}-${role.version}`" :role="role" @saved="show" />
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import PermissionForm from '@/modules/users/components/PermissionForm.vue';
import { roleService } from '@/modules/users/services/userService';

const props = defineProps({ code: { type: String, required: true } });
const { record: role, loadError, load } = useRecord(() => props.code, async (code) => (await roleService.get(code)).data.data.role, 'role');

function show(saved) {
  role.value = saved;
}
</script>
