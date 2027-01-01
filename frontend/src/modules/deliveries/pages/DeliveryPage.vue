<template>
  <RouterLink :to="{ name: 'deliveries' }" class="text-link text-sm">← Delivery requests</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!delivery && !loadError" role="status" class="mt-6 text-slate-600">Loading delivery request…</p>
  <template v-if="delivery">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ delivery.request_code }} <DeliveryStatus :status="delivery.status" /></h1>
        <p class="mt-1 text-sm text-slate-600">{{ delivery.patient.full_name }} · created on {{ formatDateTime(delivery.created_at).replace(' ', ' at ') }}</p>
      </div>
      <div v-if="delivery.status === 'scheduled' && authStore.can('deliveries.edit')" class="flex flex-wrap gap-3">
        <button type="button" class="btn-outline" @click="isCancelling = true">Cancel request</button>
        <RouterLink :to="{ name: 'delivery-edit', params: { id: delivery.id } }" class="btn-outline">Edit request</RouterLink>
      </div>
    </header>

    <ErrorBox v-if="delivery.has_passed" class="mt-5">The delivery date has passed. Choose a new date, or cancel the request.</ErrorBox>

    <div class="mt-5 grid items-start gap-4 text-sm lg:grid-cols-3">
      <div class="grid min-w-0 gap-4 md:grid-cols-2 lg:col-span-2">
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Patient</h2>
            <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'patient', params: { id: delivery.patient.id } }" class="text-link">View patient</RouterLink>
          </div>
          <p class="mt-3 break-words">{{ delivery.patient.full_name }} · {{ delivery.patient.patient_code }}</p>
          <p class="mt-1">Patient ID (NHS number): {{ formatNhsNumber(delivery.patient.nhs_number) }}</p>
          <p class="mt-1">{{ formatMobile(delivery.patient.mobile) }}</p>
        </section>
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Order and package</h2>
            <RouterLink v-if="delivery.package && authStore.can('packages.view')" :to="{ name: 'package', params: { id: delivery.package.id } }" class="text-link">View package</RouterLink>
          </div>
          <p class="mt-3">
            <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: delivery.order.id } }" class="text-link">{{ delivery.order.order_code }}</RouterLink>
            <template v-else>{{ delivery.order.order_code }}</template>
            <template v-if="delivery.package"> · {{ delivery.package.package_code }}</template>
          </p>
          <p class="mt-1 break-words">Prescription reference: {{ delivery.order.rxweb_order_ref }}</p>
          <p v-if="delivery.package" class="mt-1">Package ready on {{ formatDateTime(delivery.package.ready_at).replace(' ', ' at ') }}</p>
        </section>
        <section class="card p-5 md:col-span-2">
          <h2 class="font-semibold">Delivery</h2>
          <dl class="mt-3 grid gap-x-6 gap-y-3 sm:grid-cols-2">
            <div v-for="row in rows" :key="row.label" :class="row.wide && 'sm:col-span-2'">
              <dt class="text-slate-600">{{ row.label }}</dt>
              <dd class="break-words">{{ row.value }}</dd>
            </div>
          </dl>
        </section>
      </div>
      <div class="space-y-4">
        <ProgressSteps :steps="steps" />
        <section class="card p-5">
          <h2 class="font-semibold">History</h2>
          <ol class="mt-3 space-y-3">
            <li v-for="(event, index) in delivery.events" :key="index">
              <p class="font-medium">{{ EVENTS[event.event] ?? event.event }}</p>
              <p v-if="event.changed_fields.length">Changed: {{ event.changed_fields.map((field) => FIELDS[field] ?? field).join(', ') }}</p>
              <p class="break-words text-slate-600">{{ [formatDateTime(event.created_at), event.done_by].filter(Boolean).join(' · ') }}</p>
            </li>
          </ol>
        </section>
      </div>
    </div>
    <CancelDialog v-if="isCancelling" :delivery="delivery" @saved="load" @close="isCancelling = false" />
  </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import CancelDialog from '@/modules/deliveries/components/CancelDialog.vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { useDelivery } from '@/modules/deliveries/composables';
import { EVENTS, FIELDS, TYPES, TYPE_HINTS, progressOf, riderOf } from '@/modules/deliveries/labels';
import { addressLine } from '@/modules/patients/labels';
import { formatDate, formatDateTime, formatMobile, formatNhsNumber } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const { delivery, loadError, load } = useDelivery(() => props.id);
const isCancelling = ref(false);

const steps = computed(() => progressOf(delivery.value));
const rows = computed(() => {
  const { delivery_type: type, delivery_date: date, neighbour_name: neighbour, neighbour_door: door, note, cancel_reason: reason } = delivery.value;
  return [
    { label: 'Delivery type', value: `${TYPES[type]}, ${TYPE_HINTS[type].toLowerCase()}` },
    { label: 'Delivery date', value: formatDate(date) },
    { label: 'Delivery address', value: addressLine(delivery.value), wide: true },
    { label: 'Neighbour, if not at home', value: neighbour ? `${neighbour}, door ${door}` : 'Not added' },
    { label: 'Rider', value: riderOf(delivery.value) },
    { label: 'Note for the rider', value: note ?? '—', wide: true },
    ...(reason ? [{ label: 'Reason for cancelling', value: reason, wide: true }] : []),
  ];
});
</script>
