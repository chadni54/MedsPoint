<template>
  <RouterLink :to="{ name: 'returns' }" class="text-link text-sm">← Returns</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!item" role="status" class="mt-6 text-slate-600">Loading return…</p>
  <template v-if="item">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ item.package.package_code }} <GreyBadge>{{ STATUSES[item.status] }}</GreyBadge></h1>
        <p class="mt-1 text-sm text-slate-600">
          <RouterLink :to="{ name: 'delivery', params: { id: item.delivery.id } }" class="text-link">{{ item.delivery.request_code }}</RouterLink> · {{ item.patient.full_name }}
        </p>
      </div>
      <RouterLink v-if="item.status === 'waiting' && authStore.can('deliveries.edit')" :to="{ name: 'return-confirm', params: { id } }" class="btn-primary">Confirm return</RouterLink>
      <RouterLink v-else-if="item.failure.is_rescheduled" :to="{ name: 'failed-delivery', params: { id: item.failure.id } }" class="btn-outline">View new delivery</RouterLink>
      <RouterLink
        v-else-if="item.status === 'returned' && authStore.can('deliveries.assign')"
        :to="{ name: 'failed-delivery-reschedule', params: { id: item.failure.id } }"
        class="btn-outline"
      >
        Reschedule delivery
      </RouterLink>
    </header>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-3">
      <section class="card p-5">
        <h2 class="font-semibold">Return</h2>
        <p class="mt-3">Rider: {{ item.rider.full_name }}</p>
        <p class="mt-1 break-words">Rider comments: {{ item.rider_comment ?? 'none' }}</p>
        <p class="mt-1">Brought back: {{ broughtBackText(item) }}</p>
        <p class="mt-1 text-slate-600">Started by {{ item.started_by }}, {{ formatDateTime(item.started_at) }}</p>
      </section>
      <section class="card p-5">
        <div class="flex items-baseline justify-between">
          <h2 class="font-semibold">Failed attempt</h2>
          <RouterLink :to="{ name: 'failed-delivery', params: { id: item.failure.id } }" class="text-link">View</RouterLink>
        </div>
        <p class="mt-3">Reason: {{ REASONS[item.reason] }}</p>
        <p v-if="item.failure.comment" class="mt-1 break-words">Comment: {{ item.failure.comment }}</p>
        <p class="mt-1">Attempt: {{ dayAndTime(item.failure.attempted_at) }}</p>
        <p class="mt-1">Order: {{ item.order.order_code }} · {{ TYPES[item.delivery.delivery_type] }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Staff confirmation</h2>
        <template v-if="item.status === 'waiting'">
          <p class="mt-3">Not confirmed yet.</p>
          <p class="mt-1">Confirm when the package is at the pharmacy.</p>
        </template>
        <template v-else>
          <p class="mt-3">Confirmed by {{ item.confirmed_by }}</p>
          <p class="mt-1">{{ dayAndTime(item.confirmed_at) }}</p>
          <p v-if="item.staff_comment" class="mt-1 break-words">Comment: {{ item.staff_comment }}</p>
        </template>
      </section>
    </div>
  </template>
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { TYPES } from '@/modules/deliveries/labels';
import { REASONS, dayAndTime } from '@/modules/failed-deliveries/labels';
import { STATUSES, broughtBackText } from '@/modules/returns/labels';
import { returnService } from '@/modules/returns/services/returnService';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { formatDateTime } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const { record: item, loadError, load } = useRecord(() => props.id, returnService.get, 'return');
</script>
