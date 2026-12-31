<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(page)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="text-slate-600">Loading orders…</p>
  <div v-else-if="meta.total === 0" class="card px-6 py-10 text-center">
    <p class="font-semibold">No orders yet</p>
    <p class="mt-1 text-sm text-slate-600"><slot name="empty" /></p>
  </div>
  <template v-else>
    <div class="card relative overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <template v-for="order in orders" :key="order.id">
            <tr>
              <td class="whitespace-nowrap">
                <RouterLink :to="{ name: 'order', params: { id: order.id } }" class="text-link">{{ order.order_code }}</RouterLink>
              </td>
              <td class="whitespace-nowrap">{{ order.rxweb_order_ref }}</td>
              <td class="whitespace-nowrap">{{ formatDayOf(order.entered_at) }}</td>
              <td>
                <button
                  v-if="order.items.length > 1"
                  type="button"
                  class="flex cursor-pointer items-center gap-1 rounded-sm text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                  :aria-expanded="order.id === openId"
                  @click="openId = order.id === openId ? null : order.id"
                >
                  {{ order.id === openId ? `${order.items.length} medicines` : medicineSummary(order) }}
                  <ChevronDownIcon class="h-4 w-4 shrink-0" :class="order.id === openId && 'rotate-180'" aria-hidden="true" />
                </button>
                <template v-else>{{ medicineSummary(order) }}</template>
              </td>
              <td>{{ daysOfSupply(order) }}</td>
              <td>{{ SOURCES[order.source] }}</td>
              <td><OrderStatus :status="order.status" /></td>
            </tr>
            <tr v-if="order.id === openId" class="bg-slate-50">
              <td :colspan="COLUMNS.length">
                <ul class="space-y-1">
                  <li v-for="item in order.items" :key="item.label + item.quantity_label">{{ item.label }} · {{ item.quantity_label }} · {{ item.days_of_supply }} days</li>
                </ul>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <PageButtons :meta="meta" @change="load" />
  </template>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { ChevronDownIcon } from '@heroicons/vue/16/solid';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import OrderStatus from '@/modules/orders/components/OrderStatus.vue';
import { SOURCES, daysOfSupply, medicineSummary } from '@/modules/orders/labels';
import { orderService } from '@/modules/orders/services/orderService';
import { formatDayOf } from '@/utils/format';

/** The Orders tab of the patient record (screens 14 and 15). */
const COLUMNS = ['Order ID', 'RXWeb ref', 'Entered on', 'Medicines', 'Days of supply', 'Order from', 'Status'];

const props = defineProps({ patientId: { type: String, required: true } });

const orders = ref([]);
const meta = ref(null);
const page = ref(1);
const openId = ref(null);
const loadError = ref('');

async function load(newPage) {
  page.value = newPage;
  loadError.value = '';
  try {
    const { data } = await orderService.search({ patient_id: props.patientId, days: null, page: newPage });
    ({ orders: orders.value, meta: meta.value } = data.data);
  } catch {
    loadError.value = 'Orders could not be loaded.';
  }
}

onMounted(() => load(1));
</script>
