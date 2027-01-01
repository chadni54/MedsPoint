<template>
  <RouterLink :to="{ name: 'inventory' }" class="text-link text-sm">← Inventory</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!record" role="status" class="mt-6 text-slate-600">Loading medicine…</p>
  <template v-else>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ medicine.label }} <StockBadges :medicine="medicine" /></h1>
        <p class="mt-1 text-sm text-slate-600">{{ detailsOf(medicine) }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <RouterLink v-if="demand && authStore.can('patients.view')" :to="{ name: 'inventory-patients-due', params: { id }, query: { days: demand.days } }" class="btn-outline">View forecast</RouterLink>
        <RouterLink v-if="canEdit" :to="updateRoute()" class="btn-primary">Update stock</RouterLink>
      </div>
    </header>

    <ErrorBox v-if="medicine.expired_quantity" class="mt-5">
      {{ inBoxes(medicine.expired_quantity, medicine) }} expired and cannot be dispensed. Take them off the shelf and record a stock out.
    </ErrorBox>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section class="card space-y-1.5 p-5">
        <h2 class="mb-3 font-semibold">Stock now</h2>
        <p>Current stock: <strong>{{ inBoxes(medicine.stock_quantity, medicine) }}</strong></p>
        <p v-if="medicine.expiring_quantity">Expires within 90 days: {{ inBoxes(medicine.expiring_quantity, medicine) }}</p>
        <p v-if="medicine.last_change">Last updated: {{ formatDate(medicine.last_change.on) }}<template v-if="medicine.last_change.by"> by {{ medicine.last_change.by }}</template></p>
        <p v-if="demand && medicine.is_active" :class="demand.to_order && 'font-medium text-red-800'">
          {{ demand.to_order ? `Order ${boxes(demand.to_order)} to cover the next ${demand.days} days` : `Enough for the next ${demand.days} days` }}
        </p>
      </section>
      <section class="card space-y-1.5 p-5">
        <h2 class="mb-3 font-semibold">Needed in the next {{ demand?.days ?? 14 }} days</h2>
        <template v-if="demand">
          <p>Repeat patients who are due: {{ boxes(demand.boxes) }}</p>
          <p>Safety buffer {{ record.safety_buffer_percent }}%: {{ boxes(demand.buffer) }}</p>
          <p>Total needed: <strong>{{ boxes(demand.total) }}</strong></p>
        </template>
        <p v-else>
          Not known without a pack size.
          <RouterLink v-if="authStore.can('medicines.manage')" :to="{ name: 'medicine-edit', params: { id } }" class="text-link">Add the pack size</RouterLink>
        </p>
      </section>
    </div>

    <StockHistory :key="version" class="mt-8" :medicine="medicine" />

    <section class="mt-8">
      <h2 class="font-semibold">Batches</h2>
      <div class="card relative mt-3 overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr><th scope="col">Batch number</th><th scope="col">Expires</th><th scope="col">In stock</th><th v-if="canEdit || canAdjust" scope="col">Action</th></tr>
          </thead>
          <tbody>
            <tr v-for="batch in medicine.batches" :key="batch.id">
              <td>{{ batchName(batch) }}</td>
              <td class="whitespace-nowrap" :class="batch.is_expired && 'font-medium text-red-800'">{{ expiry(batch) }}<template v-if="batch.is_expired"> · expired</template><template v-else-if="batch.expires_soon"> · soon</template></td>
              <td class="whitespace-nowrap">{{ inBoxes(batch.quantity, medicine) }}</td>
              <td v-if="canEdit || canAdjust" class="whitespace-nowrap">
                <div class="flex gap-2">
                  <RouterLink v-if="canEdit && batch.is_expired" :to="updateRoute('out', batch)" class="btn-outline">Stock out<span class="sr-only"> {{ batchName(batch) }}</span></RouterLink>
                  <button v-if="canAdjust" type="button" class="btn-outline" @click="correcting = batch">Correct batch<span class="sr-only"> {{ batchName(batch) }}</span></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-if="medicine.batches.length === 0" class="border-t border-slate-200 p-8 text-center text-sm text-slate-600">No stock</p>
      </div>
    </section>

    <BatchDialog v-if="correcting" :medicine="medicine" :batch="correcting" @saved="saved" @close="correcting = null" />
  </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import BatchDialog from '@/modules/inventory/components/BatchDialog.vue';
import StockBadges from '@/modules/inventory/components/StockBadges.vue';
import StockHistory from '@/modules/inventory/components/StockHistory.vue';
import { batchName, boxes, detailsOf, expiry, inBoxes } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { useStockAlertsStore } from '@/modules/inventory/stores/stockAlerts';
import { formatDate } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const stockAlerts = useStockAlertsStore();
const { record, loadError, load } = useRecord(() => props.id, inventoryService.get, 'medicine');
const medicine = computed(() => record.value.medicine);
// Null without a pack size.
const demand = computed(() => medicine.value.demand);
const canEdit = computed(() => authStore.can('inventory.edit'));
const canAdjust = computed(() => authStore.can('inventory.adjust'));

// The batch whose number or date is corrected.
const correcting = ref(null);
// Loads the history again after a change.
const version = ref(0);

const updateRoute = (type, batch) => ({ name: 'inventory-update', params: { id: props.id }, query: batch ? { type, batch: batch.id } : {} });

function saved(fresh) {
  record.value = { ...record.value, medicine: fresh };
  version.value++;
  stockAlerts.refresh();
}
</script>
