<template>
  <RouterLink :to="{ name: 'delivery-lists' }" class="text-link text-sm">← Delivery lists</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!list && !loadError" role="status" class="mt-6 text-slate-600">Loading delivery list…</p>
  <template v-if="list">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">
          {{ list.list_code }} <DeliveryStatus v-if="list.status" :status="list.status" />
          <span v-if="list.failed_count" class="text-sm font-medium text-red-800">{{ list.failed_count }} failed</span>
        </h1>
        <p class="mt-1 text-sm text-slate-600">{{ TYPES[list.delivery_type] }} · {{ formatDate(list.delivery_date) }} · {{ deliveriesText(list.delivery_count) }}</p>
      </div>
      <div v-if="canPlan" class="flex flex-wrap gap-3">
        <button type="button" class="btn-outline" @click="isAdding = true">Add deliveries</button>
        <RouterLink v-if="needsRider" :to="{ name: 'schedule-assign', query: { list: list.id } }" class="btn-primary">Assign rider</RouterLink>
      </div>
    </header>

    <ErrorBox v-if="message" class="mt-5">{{ message }}</ErrorBox>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section class="card p-5">
        <h2 class="font-semibold">List</h2>
        <p class="mt-3">Type: {{ TYPES[list.delivery_type] }}, {{ TYPE_HINTS[list.delivery_type].toLowerCase() }}</p>
        <p class="mt-1">Delivery date: {{ formatDate(list.delivery_date) }}</p>
        <p class="mt-1">Time slot: {{ list.slots.length ? list.slots.map(slotText).join(', ') : 'chosen when a rider is assigned' }}</p>
        <p class="mt-1 text-slate-600">Created on {{ formatDateTime(list.created_at).replace(' ', ' at ') }} · {{ list.created_by }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Rider</h2>
        <p v-if="!list.riders.length" class="mt-3">Not assigned</p>
        <template v-else-if="list.riders.length === 1">
          <p class="mt-3">{{ list.riders[0].full_name }} · {{ list.riders[0].rider_code }} · {{ RIDER_TYPES[list.riders[0].rider_type] }}</p>
          <p class="mt-1 text-slate-600">Assigned on {{ formatDateTime(list.assigned_at).replace(' ', ' at ') }} · {{ list.assigned_by }}</p>
        </template>
        <template v-else>
          <p v-for="rider in list.riders" :key="rider.id" class="mt-3">{{ rider.full_name }} · {{ deliveriesText(rider.delivery_count) }}</p>
        </template>
      </section>
    </div>

    <h2 class="mt-6 font-semibold">Deliveries in this list</h2>
    <div v-if="!list.deliveries.length" class="card mt-3 px-6 py-10 text-center text-sm">
      <p class="font-semibold">No deliveries left</p>
      <p class="mt-1 text-slate-600">They were cancelled or moved to another date. This list is closed.</p>
    </div>
    <div v-else class="card relative mt-3 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="delivery in list.deliveries" :key="delivery.id">
            <td class="whitespace-nowrap"><RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="text-link">{{ delivery.request_code }}</RouterLink></td>
            <td>{{ delivery.patient.full_name }}</td>
            <td class="break-words">{{ addressLine(delivery) }}</td>
            <td class="whitespace-nowrap">{{ delivery.package_code }}</td>
            <td>{{ riderOf(delivery) }}</td>
            <td><DeliveryStatus :status="delivery.status" :rider-cancelled="Boolean(delivery.rider_cancelled)" /></td>
            <td>
              <button v-if="canAssign && delivery.status === 'scheduled' && list.delivery_count > 1" type="button" class="btn-outline" :disabled="loading" @click="remove(delivery)">Remove<span class="sr-only"> {{ delivery.request_code }}</span></button>
              <RouterLink v-else-if="canAssign && delivery.status === 'rider_assigned'" :to="{ name: 'schedule-reassign', params: { id: delivery.id }, query: { list: list.id } }" class="btn-outline">Reassign<span class="sr-only"> {{ delivery.request_code }}</span></RouterLink>
              <template v-else>—</template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <AddDeliveriesDialog v-if="isAdding" :list="list" @saved="load" @close="isAdding = false" />
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES, TYPE_HINTS, riderOf, slotText } from '@/modules/deliveries/labels';
import AddDeliveriesDialog from '@/modules/delivery-lists/components/AddDeliveriesDialog.vue';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { addressLine } from '@/modules/patients/labels';
import { RIDER_TYPES } from '@/modules/riders/labels';
import { deliveriesText } from '@/modules/schedule/labels';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDateTime, ukToday } from '@/utils/format';

const COLUMNS = ['Request ID', 'Patient', 'Delivery address', 'Package ID', 'Rider', 'Status', 'Action'];

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const flash = useFlashStore();
const list = ref(null);
const loadError = ref('');
const isAdding = ref(false);

const canAssign = computed(() => authStore.can('deliveries.assign'));
// A list whose day is over, or that is closed, out or finished, gets no more deliveries.
const canPlan = computed(() => canAssign.value && ['scheduled', 'rider_assigned'].includes(list.value.status) && list.value.delivery_date >= ukToday());
const needsRider = computed(() => list.value.deliveries.some(({ status }) => status === 'scheduled'));

async function load() {
  const requestedId = props.id;
  loadError.value = '';
  try {
    const { data } = await deliveryListService.get(requestedId);
    if (requestedId === props.id) list.value = data.data.list;
  } catch (error) {
    if (requestedId !== props.id) return;
    loadError.value = error.status === 404 ? 'This delivery list was not found.' : 'The delivery list could not be loaded. Try again.';
  }
}

let removing = null;
const { message, loading, submit } = useFormSubmit(async () => {
  const { data } = await deliveryListService.remove(props.id, removing.id);
  flash.show(data.message);
});

async function remove(delivery) {
  removing = delivery;
  await submit();
  // Also after an error: a colleague may have changed the list.
  await load();
}

watch(
  () => props.id,
  () => {
    list.value = null;
    load();
  },
  { immediate: true },
);
</script>
