<template>
  <RouterLink :to="{ name: 'failed-deliveries' }" class="text-link text-sm">← Failed deliveries</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!failure" role="status" class="mt-6 text-slate-600">Loading failed delivery…</p>
  <template v-if="failure">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">
          {{ failure.delivery.request_code }}
          <DeliveryStatus v-if="failure.status === 'rescheduled'" :status="failure.delivery.status" />
          <GreyBadge v-else>{{ STATUSES[failure.status] }}</GreyBadge>
        </h1>
        <p class="mt-1 text-sm text-slate-600">{{ failure.patient.full_name }} · {{ TYPES[failure.delivery.delivery_type] }} · failed on {{ dayAndTime(failure.attempted_at) }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <RouterLink :to="{ name: 'delivery', params: { id: failure.delivery.id } }" class="btn-outline">View request</RouterLink>
        <RouterLink v-if="failure.return" :to="{ name: 'return', params: { id: failure.return.id } }" class="btn-outline">View return</RouterLink>
        <RouterLink v-if="isPlanned" :to="{ name: 'schedule', query: { date: failure.delivery.delivery_date } }" class="btn-outline">View in Schedule</RouterLink>
        <button v-if="failure.status === 'needs_review' && authStore.can('deliveries.edit')" type="button" class="btn-outline" @click="isReturning = true">Return to pharmacy</button>
        <RouterLink v-if="canReschedule(failure) && authStore.can('deliveries.assign')" :to="{ name: 'failed-delivery-reschedule', params: { id: failure.id } }" class="btn-primary">Reschedule</RouterLink>
      </div>
    </header>

    <div class="mt-5 grid gap-4 text-sm md:grid-cols-2">
      <section class="card p-5">
        <h2 class="font-semibold">Failed attempt</h2>
        <p class="mt-3">Reason: {{ REASONS[failure.reason] }}</p>
        <p class="mt-1 break-words">Rider comments: {{ failure.comment ?? 'none' }}</p>
        <p class="mt-1">Attempt: {{ dayAndTime(failure.attempted_at) }} · Rider: {{ failure.rider.full_name }}</p>
        <p class="mt-1">Planned for {{ formatDate(failure.delivery_date) }} · {{ slotText(failure.slot) }}</p>
        <p v-if="failure.recorded_by" class="mt-1 text-slate-600">Recorded by {{ failure.recorded_by }}, {{ formatDateTime(failure.recorded_at) }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Delivery</h2>
        <p class="mt-3 break-words">Address: {{ addressLine(failure) }}</p>
        <p class="mt-1">Contact number: {{ formatMobile(failure.mobile) }}</p>
        <p class="mt-1 break-words">Note for the rider: {{ failure.delivery.note ?? 'none' }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Order and package</h2>
        <p class="mt-3">
          <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: failure.order.id } }" class="text-link">{{ failure.order.order_code }}</RouterLink>
          <template v-else>{{ failure.order.order_code }}</template>
          <template v-if="failure.package"> · Package {{ failure.package.package_code }}</template>
        </p>
        <p class="mt-1 break-words">Prescription reference: {{ failure.order.rxweb_order_ref }}</p>
      </section>

      <section v-if="failure.status === 'needs_review'" class="card p-5">
        <h2 class="font-semibold">What to do now</h2>
        <p class="mt-3">Reschedule: deliver it again on a new date.</p>
        <p class="mt-1">Return to pharmacy: the package comes back to staff.</p>
      </section>
      <section v-else-if="failure.status === 'rescheduled'" class="card p-5">
        <h2 class="font-semibold">New delivery</h2>
        <p class="mt-3">New date: {{ formatDate(failure.delivery.delivery_date) }} · Time slot: {{ slotText(failure.delivery.slot) }}</p>
        <p class="mt-1">Rider: {{ newRider ? `${newRider.full_name} · ${RIDER_TYPES[newRider.rider_type]}` : 'Not assigned' }}</p>
        <p v-if="addressLine(failure.delivery) !== addressLine(failure)" class="mt-1 break-words">New address: {{ addressLine(failure.delivery) }}</p>
        <p class="mt-1 text-slate-600">Rescheduled by {{ failure.rescheduled.by }}, {{ formatDateTime(failure.rescheduled.at) }}</p>
      </section>
      <section v-else class="card p-5">
        <h2 class="font-semibold">Return</h2>
        <template v-if="failure.status === 'returning'">
          <p class="mt-3">{{ failure.rider.full_name }} brings {{ failure.package.package_code }} back to the pharmacy.</p>
          <p class="mt-1">Waiting for staff to confirm that it arrived.</p>
        </template>
        <p v-else class="mt-3">{{ failure.package.package_code }} is back at the pharmacy. Confirmed by {{ failure.return.confirmed_by }}, {{ formatDateTime(failure.return.confirmed_at) }}.</p>
      </section>

      <section v-if="failure.other_attempts.length" class="card p-5 md:col-span-2">
        <h2 class="font-semibold">Other failed attempts of this delivery</h2>
        <ul class="mt-3 space-y-1">
          <li v-for="attempt in failure.other_attempts" :key="attempt.id">
            <RouterLink :to="{ name: 'failed-delivery', params: { id: attempt.id } }" class="text-link">{{ dayAndTime(attempt.attempted_at) }}</RouterLink> · {{ REASONS[attempt.reason] }}
          </li>
        </ul>
      </section>
    </div>

    <ConfirmDialog v-if="isReturning" :title="`Return ${failure.package.package_code} to the pharmacy?`" confirm-label="Return to pharmacy" :action="startReturn" @close="isReturning = false">
      {{ failure.rider.full_name }} brings the package back. The delivery is not tried again unless staff reschedule it. Staff confirm when the package arrives.
    </ConfirmDialog>
  </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES, isOpen, slotText } from '@/modules/deliveries/labels';
import { REASONS, STATUSES, canReschedule, dayAndTime } from '@/modules/failed-deliveries/labels';
import { failedDeliveryService } from '@/modules/failed-deliveries/services/failedDeliveryService';
import { addressLine } from '@/modules/patients/labels';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { RIDER_TYPES } from '@/modules/riders/labels';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDateTime, formatMobile } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const flash = useFlashStore();
const { record: failure, loadError, load } = useRecord(() => props.id, failedDeliveryService.get, 'failed delivery');
const isReturning = ref(false);

const isPlanned = computed(() => failure.value.status === 'rescheduled' && isOpen(failure.value.delivery));
const newRider = computed(() => failure.value.delivery.rider);

async function startReturn() {
  const { data } = await failedDeliveryService.startReturn(props.id, failure.value.delivery.version);
  flash.show(data.message, 'Confirm it in Returns when the package arrives.');
  await load();
}
</script>
