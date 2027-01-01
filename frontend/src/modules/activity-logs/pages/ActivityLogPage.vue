<template>
  <RouterLink :to="{ name: 'activity-logs' }" class="text-link text-sm">← Activity logs</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!entry && !loadError" role="status" class="mt-6 text-slate-600">Loading entry…</p>
  <template v-if="entry">
    <h1 class="mt-3 text-2xl font-semibold">{{ entry.action }}</h1>
    <p class="mt-1 text-sm text-slate-600">{{ entry.module }}<template v-if="entry.record"> · {{ entry.record.label }}</template></p>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section class="card p-5">
        <h2 class="font-semibold">Who and when</h2>
        <p class="mt-3">User: {{ entry.user_name }}</p>
        <p class="mt-1">Role: {{ entry.role ?? '—' }}</p>
        <p class="mt-1">Date and time: {{ formatDateTime(entry.occurred_at) }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Record</h2>
        <p class="mt-3">Module: {{ entry.module }}</p>
        <p class="mt-1">
          Record: <RouterLink v-if="page" :to="page" class="text-link">{{ entry.record.label }}</RouterLink><template v-else>{{ entry.record?.label ?? '—' }}</template>
        </p>
        <p class="mt-1">Action: {{ entry.action }}</p>
      </section>
    </div>

    <div v-if="entry.changes.length" class="card mt-4 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Field</th><th scope="col">Before</th><th scope="col">After</th></tr>
        </thead>
        <tbody>
          <tr v-for="(change, index) in entry.changes" :key="index">
            <th scope="row" class="text-left font-medium">{{ change.field }}</th>
            <td v-if="change.is_hidden" colspan="2" class="text-slate-600">Changed</td>
            <template v-else>
              <td>{{ change.before ?? '(empty)' }}</td>
              <td>{{ change.after ?? '(empty)' }}</td>
            </template>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-if="entry.changes.some((change) => change.is_hidden)" class="mt-3 text-sm text-slate-600">
      “Changed” means that the values are private, so they are not in this log.
      <template v-if="page && entry.record.type === 'patient'">The record of the patient has the full history.</template>
    </p>
  </template>
</template>

<script setup>
import { computed } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { recordPage } from '@/modules/activity-logs/records';
import { activityLogService } from '@/modules/activity-logs/services/activityLogService';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { formatDateTime } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });
const authStore = useAuthStore();
const { record: entry, loadError, load } = useRecord(() => props.id, async (id) => (await activityLogService.get(id)).data.data.entry, 'entry');
const page = computed(() => recordPage(entry.value.record, authStore.can));
</script>
