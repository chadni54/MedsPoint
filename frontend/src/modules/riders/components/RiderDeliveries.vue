<template>
  <div class="mt-6 flex flex-wrap items-baseline justify-between gap-2">
    <h2 class="font-semibold">{{ onlyOpen ? 'Unfinished deliveries on every date' : `Deliveries on ${formatDate(date || ukToday())}` }}</h2>
    <button type="button" class="text-link cursor-pointer text-sm" @click="onlyOpen = !onlyOpen">{{ onlyOpen ? 'Show today' : 'Show all unfinished deliveries' }}</button>
  </div>
  <ErrorBox v-if="loadError" class="mt-3">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load(1)">Try again</button>
  </ErrorBox>
  <p v-else-if="!meta" role="status" class="mt-3 text-sm text-slate-600">Loading deliveries…</p>
  <div v-else-if="meta.total === 0" class="card mt-3 px-6 py-10 text-center text-sm">
    <p class="font-semibold">{{ onlyOpen ? 'No unfinished deliveries' : 'No deliveries assigned yet' }}</p>
    <p v-if="!onlyOpen" class="mt-1 text-slate-600">Assign deliveries from Delivery lists or Schedule.</p>
  </div>
  <template v-else>
    <div class="card relative mt-3 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="delivery in deliveries" :key="delivery.id">
            <td class="whitespace-nowrap">{{ delivery.request_code }}</td>
            <td>{{ delivery.patient.full_name }}</td>
            <td class="whitespace-nowrap">{{ TYPES[delivery.delivery_type] }}</td>
            <td class="whitespace-nowrap">{{ formatDate(delivery.delivery_date) }}</td>
            <td class="whitespace-nowrap">{{ delivery.delivery_list?.list_code ?? '—' }}</td>
            <td><DeliveryStatus :status="delivery.status" /></td>
            <td class="whitespace-nowrap">{{ formatDateTime(delivery.assigned_at) }}</td>
            <td><RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="btn-outline">View<span class="sr-only"> {{ delivery.request_code }}</span></RouterLink></td>
          </tr>
        </tbody>
      </table>
    </div>
    <PageButtons :meta="meta" @change="load" />
  </template>
</template>

<script setup>
import { ref, watch } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES } from '@/modules/deliveries/labels';
import { riderService } from '@/modules/riders/services/riderService';
import { formatDate, formatDateTime, ukToday } from '@/utils/format';

const COLUMNS = ['Request ID', 'Patient', 'Type', 'Delivery date', 'Delivery list', 'Status', 'Assigned on', 'Action'];

/** Needs deliveries.view. */
const props = defineProps({ riderId: { type: String, required: true } });
/** False for today, true for the unfinished ones of every date. */
const onlyOpen = defineModel('onlyOpen', { type: Boolean, default: false });

const deliveries = ref([]);
const date = ref('');
const meta = ref(null);
const loadError = ref('');
let latestRequest = 0;

async function load(page) {
  const request = ++latestRequest;
  loadError.value = '';
  try {
    const { data } = await riderService.deliveries(props.riderId, { page, ...(onlyOpen.value ? { only_open: 1 } : {}) });
    if (request === latestRequest) ({ deliveries: deliveries.value, date: date.value, meta: meta.value } = data.data);
  } catch {
    if (request === latestRequest) loadError.value = 'The deliveries could not be loaded.';
  }
}

watch(
  () => [props.riderId, onlyOpen.value],
  () => {
    meta.value = null;
    load(1);
  },
  { immediate: true },
);
</script>
