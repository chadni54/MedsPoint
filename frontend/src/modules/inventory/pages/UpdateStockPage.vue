<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← {{ record?.medicine.label ?? 'Medicine stock' }}</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Update stock</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!record" role="status" class="mt-6 text-slate-600">Loading medicine…</p>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">{{ detailsOf(record.medicine) }}</p>
    <p class="mt-1 text-sm text-slate-600">Current stock: {{ inBoxes(record.medicine.stock_quantity, record.medicine) }}. Dispensed orders are taken out automatically.</p>
    <UpdateStockForm :key="record.medicine.id" :medicine="record.medicine" :start-type="startType" :start-batch="String(route.query.batch ?? '')" @reload="load" />
  </template>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import UpdateStockForm from '@/modules/inventory/components/UpdateStockForm.vue';
import { detailsOf, inBoxes } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';

const props = defineProps({ id: { type: String, required: true } });

const route = useRoute();
const { record, loadError, load } = useRecord(() => props.id, inventoryService.get, 'medicine');
const returnTo = computed(() => ({ name: 'inventory-medicine', params: { id: props.id } }));
const startType = computed(() => (route.query.type === 'out' ? 'out' : 'in'));
</script>
