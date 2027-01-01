<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(page)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="text-slate-600">Loading deliveries…</p>
  <div v-else-if="meta.total === 0" class="card px-6 py-10 text-center">
    <p class="font-semibold">No deliveries yet</p>
    <p class="mt-1 text-sm text-slate-600">Create a delivery request when an order is packed.</p>
  </div>
  <template v-else>
    <div class="card relative overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="delivery in deliveries" :key="delivery.id">
            <td class="whitespace-nowrap">
              <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="text-link">{{ delivery.request_code }}</RouterLink>
            </td>
            <td class="whitespace-nowrap">{{ delivery.order.order_code }}</td>
            <td class="whitespace-nowrap">{{ TYPES[delivery.delivery_type] }}</td>
            <td><DeliveryDate :delivery="delivery" /></td>
            <td class="whitespace-nowrap">{{ riderOf(delivery) }}</td>
            <td><DeliveryStatus :status="delivery.status" :rider-cancelled="Boolean(delivery.rider_cancelled)" /></td>
            <td class="whitespace-nowrap">{{ lastUpdated(delivery.updated_at) }}</td>
            <td class="break-words">{{ delivery.note ?? '—' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <PageButtons :meta="meta" @change="load" />
  </template>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import DeliveryDate from '@/modules/deliveries/components/DeliveryDate.vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES, lastUpdated, riderOf } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';

/** The Deliveries tab of the patient record (screen 16). */
const COLUMNS = ['Request ID', 'Order', 'Type', 'Delivery date', 'Rider', 'Status', 'Last updated', 'Proof / note'];

const props = defineProps({ patientId: { type: String, required: true } });

const deliveries = ref([]);
const meta = ref(null);
const page = ref(1);
const loadError = ref('');

async function load(newPage) {
  page.value = newPage;
  loadError.value = '';
  try {
    const { data } = await deliveryService.search({ patient_id: props.patientId, page: newPage });
    ({ deliveries: deliveries.value, meta: meta.value } = data.data);
  } catch {
    loadError.value = 'Deliveries could not be loaded.';
  }
}

onMounted(() => load(1));
</script>
