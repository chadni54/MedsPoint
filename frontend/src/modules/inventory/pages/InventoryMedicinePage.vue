<template>
  <RouterLink :to="{ name: 'inventory' }" class="text-link text-sm">← Inventory</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicine" role="status" class="mt-6 text-slate-600">Loading medicine…</p>
  <template v-else>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ medicine.label }} <StockState :medicine="medicine" /></h1>
      <div v-if="authStore.can('inventory.edit')" class="flex flex-wrap gap-3">
        <button v-if="medicine.batches.length" type="button" class="btn-outline" @click="open('out')">Stock out</button>
        <button type="button" class="btn-primary" @click="open('in')">Stock in</button>
      </div>
    </header>

    <ErrorBox v-if="medicine.expired_quantity" class="mt-5">
      {{ medicine.expired_quantity }} {{ medicine.unit }} have expired and cannot be dispensed. Take them off the shelf and record a stock out.
    </ErrorBox>

    <div class="mt-5 grid items-start gap-4 text-sm lg:grid-cols-3">
      <section class="card p-5">
        <div class="flex items-baseline justify-between">
          <h2 class="font-semibold">Stock</h2>
          <button v-if="canAdjust" type="button" class="text-link cursor-pointer" @click="open('levels')">Change levels</button>
        </div>
        <p class="mt-3 text-3xl font-semibold">{{ medicine.stock_quantity }} <span class="text-base font-normal">{{ medicine.unit }}</span></p>
        <dl class="mt-3 space-y-1">
          <div v-for="[name, value] in stockRows" :key="name" class="flex justify-between gap-4"><dt class="text-slate-600">{{ name }}</dt><dd>{{ value }}</dd></div>
        </dl>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Forecast</h2>
        <p v-if="medicine.forecast.missing_reason" class="mt-3 text-slate-600">{{ whyNoForecast(medicine) }}</p>
        <template v-else>
          <dl class="mt-3 space-y-1">
            <div v-for="[name, value] in forecastRows" :key="name" class="flex justify-between gap-4"><dt class="text-slate-600">{{ name }}</dt><dd class="text-right">{{ value }}</dd></div>
          </dl>
          <p class="mt-3 text-slate-600">An estimate from the last {{ days(medicine.forecast.history_days) }}. Stock that is already on its way is not counted.</p>
        </template>
      </section>
      <UsageChart :key="version" :medicine-id="medicine.id" :unit="medicine.unit" />
    </div>

    <section class="mt-8">
      <h2 class="font-semibold">Batches</h2>
      <div class="card relative mt-3 overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr><th scope="col">Batch number</th><th scope="col">Expires</th><th scope="col">In stock</th><th v-if="canAdjust || authStore.can('inventory.edit')" scope="col">Action</th></tr>
          </thead>
          <tbody>
            <tr v-for="batch in medicine.batches" :key="batch.id">
              <td>{{ batchName(batch) }}</td>
              <td class="whitespace-nowrap" :class="batch.is_expired && 'font-medium text-red-800'">{{ expiry(batch) }}<template v-if="batch.is_expired"> · expired</template><template v-else-if="batch.expires_soon"> · soon</template></td>
              <td>{{ batch.quantity }}</td>
              <td v-if="canAdjust || authStore.can('inventory.edit')" class="space-x-2 whitespace-nowrap">
                <button v-if="authStore.can('inventory.edit') && batch.is_expired" type="button" class="btn-outline" @click="open('out', batch)">Stock out<span class="sr-only"> {{ batchName(batch) }}</span></button>
                <button v-if="canAdjust" type="button" class="btn-outline" @click="open('adjust', batch)">Adjust<span class="sr-only"> {{ batchName(batch) }}</span></button>
                <button v-if="canAdjust" type="button" class="btn-outline" @click="open('batch', batch)">Correct<span class="sr-only"> {{ batchName(batch) }}</span></button>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-if="medicine.batches.length === 0" class="border-t border-slate-200 p-8 text-center text-sm text-slate-600">No stock</p>
      </div>
    </section>

    <StockHistory :key="version" class="mt-8" :medicine-id="medicine.id" />

    <component :is="DIALOGS[dialog.name]" v-if="dialog" :medicine="medicine" v-bind="dialog.batch ? { batch: dialog.batch } : {}" @saved="saved" @close="dialog = null" />
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import AdjustDialog from '@/modules/inventory/components/AdjustDialog.vue';
import BatchDialog from '@/modules/inventory/components/BatchDialog.vue';
import LevelsDialog from '@/modules/inventory/components/LevelsDialog.vue';
import StockHistory from '@/modules/inventory/components/StockHistory.vue';
import StockInDialog from '@/modules/inventory/components/StockInDialog.vue';
import StockOutDialog from '@/modules/inventory/components/StockOutDialog.vue';
import StockState from '@/modules/inventory/components/StockState.vue';
import UsageChart from '@/modules/inventory/components/UsageChart.vue';
import { batchName, days, expiry, runsOut, suggestion, whyNoForecast } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { useStockAlertsStore } from '@/modules/inventory/stores/stockAlerts';

const DIALOGS = { in: StockInDialog, out: StockOutDialog, adjust: AdjustDialog, batch: BatchDialog, levels: LevelsDialog };

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const stockAlerts = useStockAlertsStore();
const medicine = ref(null);
const loadError = ref('');
// { name, batch }
const dialog = ref(null);
// Loads the chart and the history again after a change.
const version = ref(0);
const canAdjust = computed(() => authStore.can('inventory.adjust'));

const stockRows = computed(() => [
  ['Reorder level', medicine.value.reorder_level ?? 'Not set'],
  ['Minimum stock', medicine.value.minimum_stock ?? 'Not set'],
  ['Needed for waiting orders', medicine.value.waiting_quantity],
  ...(medicine.value.expiring_quantity ? [['Expiring soon', medicine.value.expiring_quantity]] : []),
  ...(medicine.value.pack_size ? [['Pack size', medicine.value.pack_size]] : []),
]);
const forecastRows = computed(() => {
  const { forecast, unit } = medicine.value;
  return [
    ['Average use a day', `${forecast.average_daily_use < 0.1 ? 'less than 0.1' : forecast.average_daily_use} ${unit}`],
    ['Runs out', runsOut(medicine.value)],
    [`Demand for ${days(forecast.cover_days)}`, `${forecast.projected_demand} ${unit}`],
    ['Suggested order', suggestion(medicine.value)],
  ];
});

const open = (name, batch = null) => {
  dialog.value = { name, batch };
};

async function load() {
  const requestedId = props.id;
  loadError.value = '';
  try {
    const { data } = await inventoryService.get(requestedId);
    if (requestedId === props.id) medicine.value = data.data.medicine;
  } catch (error) {
    if (requestedId === props.id) loadError.value = error.status === 404 ? 'This medicine was not found.' : 'The medicine could not be loaded. Try again.';
  }
}

function saved(fresh) {
  medicine.value = fresh;
  version.value++;
  stockAlerts.refresh();
}

watch(
  () => props.id,
  () => {
    medicine.value = null;
    load();
  },
  { immediate: true },
);
</script>
