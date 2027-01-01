<template>
  <UsersHeader open="users" :total="found?.total_users ?? null">
    <RouterLink :to="{ name: 'user-add' }" class="btn-primary">+ Add user</RouterLink>
  </UsersHeader>

  <form role="search" class="mt-4 flex flex-wrap gap-3" @submit.prevent="openPage(1)">
    <input
      v-model="store.filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by name or email address"
      aria-label="Search by name or email address"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="store.filters.role" aria-label="Role" :class="FILTER">
      <option value="">Role: All</option>
      <option v-for="(label, role) in ROLES" :key="role" :value="role">{{ label }}</option>
    </select>
    <select v-model="store.filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option v-for="(label, status) in USER_STATUSES" :key="status" :value="status">{{ label }}</option>
    </select>
  </form>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>

  <div v-if="found?.meta.total === 0 && !loading" role="status" class="card mt-4 px-6 py-12 text-center">
    <p class="font-semibold">No users found</p>
    <p class="mt-1 text-sm text-slate-600">Check the spelling, or clear the filters.</p>
    <button type="button" class="btn-outline mt-5" @click="store.clearFilters()">Clear filters</button>
  </div>
  <div v-else class="card relative mt-4 overflow-x-auto" :aria-busy="loading">
    <table class="data-table">
      <thead>
        <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
      </thead>
      <tbody :class="loading && 'opacity-60'">
        <tr v-for="user in found?.users" :key="user.id">
          <td>{{ user.full_name }}</td>
          <td>{{ user.email }}</td>
          <td>{{ user.role.name }}</td>
          <td><GreyBadge>{{ USER_STATUSES[user.status] }}</GreyBadge></td>
          <td><RouterLink :to="{ name: 'user', params: { id: user.id } }" class="btn-outline">View<span class="sr-only"> {{ user.full_name }}</span></RouterLink></td>
        </tr>
      </tbody>
    </table>
    <p v-if="!found && loading" role="status" class="border-t border-slate-200 p-10 text-center text-slate-600">Loading users…</p>
  </div>
  <PageButtons v-if="found?.meta.total" :meta="found.meta" @change="openPage" />
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { usePagedList } from '@/composables/usePagedList';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import UsersHeader from '@/modules/users/components/UsersHeader.vue';
import { ROLES, USER_STATUSES } from '@/modules/users/labels';
import { userService } from '@/modules/users/services/userService';
import { useUsersPageStore } from '@/modules/users/stores/usersPage';

const COLUMNS = ['Staff name', 'Email address', 'Role', 'Status', 'Action'];
const FILTER = 'h-11 max-w-56 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';

const store = useUsersPageStore();
store.openFor(useAuthStore().user.id);

const { found, loading, loadError, load, openPage } = usePagedList(store, async (query) => (await userService.search(query)).data.data, 'Users');
</script>
