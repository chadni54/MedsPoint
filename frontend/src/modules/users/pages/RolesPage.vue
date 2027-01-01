<template>
  <UsersHeader open="roles" :total="total" />

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!roles" role="status" class="mt-6 text-slate-600">Loading roles…</p>
  <div v-else class="card mt-4 overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr><th scope="col">Role</th><th scope="col">Users</th><th scope="col">Can use</th><th scope="col">Action</th></tr>
      </thead>
      <tbody>
        <tr v-for="role in roles" :key="role.code">
          <td class="font-medium whitespace-nowrap">{{ role.name }}</td>
          <td>{{ role.users }}</td>
          <td>{{ role.is_editable ? role.can_use.join(', ') || 'Nothing yet' : 'Rider app only. Riders do not see the NHS number.' }}</td>
          <td>
            <RouterLink v-if="role.is_editable" :to="{ name: 'role', params: { code: role.code } }" class="btn-outline">Edit<span class="sr-only"> {{ role.name }}</span></RouterLink>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import UsersHeader from '@/modules/users/components/UsersHeader.vue';
import { roleService } from '@/modules/users/services/userService';

const roles = ref(null);
const loadError = ref('');

// The tab "Users" has no riders.
const total = computed(() => roles.value?.filter((role) => role.is_editable).reduce((sum, role) => sum + role.users, 0) ?? null);

async function load() {
  loadError.value = '';
  try {
    roles.value = (await roleService.all()).data.data.roles;
  } catch {
    loadError.value = 'Roles could not be loaded. Try again.';
  }
}

onMounted(load);
</script>
