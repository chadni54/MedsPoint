<template>
  <p v-if="loadError" class="text-sm font-medium text-red-800">
    {{ loadError }} <button type="button" class="btn-outline ml-2" @click="load">Try again</button>
  </p>
  <p v-else-if="!type || !date" class="text-sm text-slate-600">Enter the delivery date to see the delivery requests.</p>
  <p v-else-if="!choices" role="status" class="text-sm text-slate-600">Loading delivery requests…</p>
  <p v-else-if="!choices.deliveries.length" class="card px-4 py-6 text-center text-sm">No delivery requests are ready for this type and date.</p>
  <template v-else>
    <div class="card relative max-h-[60vh] overflow-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="delivery in choices.deliveries" :key="delivery.id">
            <td><input v-model="chosen" type="checkbox" :value="delivery.id" :aria-label="`Choose ${delivery.request_code}`" class="h-4.5 w-4.5 cursor-pointer accent-brand-600" /></td>
            <td class="whitespace-nowrap">{{ delivery.request_code }}</td>
            <td>{{ delivery.patient.full_name }}</td>
            <td class="break-words">{{ addressLine(delivery) }}</td>
            <td class="whitespace-nowrap">{{ delivery.package_code }}</td>
            <td><DeliveryStatus :status="delivery.status" :rider-cancelled="Boolean(delivery.rider_cancelled)" /></td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-if="choices.has_more" class="mt-2 text-sm text-slate-600">Only the first {{ choices.deliveries.length }} are shown.</p>
  </template>
  <p class="mt-2 text-sm" role="status">{{ chosen.length }} chosen</p>
</template>

<script setup>
import { ref, watch } from 'vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { addressLine } from '@/modules/patients/labels';

const COLUMNS = ['Choose', 'Request ID', 'Patient', 'Delivery address', 'Package ID', 'Status'];

const props = defineProps({
  type: { type: String, required: true },
  date: { type: String, required: true },
});
/** IDs of the chosen requests. */
const chosen = defineModel({ type: Array, required: true });

const choices = ref(null);
const loadError = ref('');
let latestRequest = 0;

/** Also clears the choice: a request fits only one type and date. */
async function load() {
  const request = ++latestRequest;
  chosen.value = [];
  choices.value = null;
  loadError.value = '';
  if (!props.type || !props.date) return;

  try {
    const { data } = await deliveryListService.choices(props.type, props.date);
    if (request === latestRequest) choices.value = data.data;
  } catch {
    if (request === latestRequest) loadError.value = 'The delivery requests could not be loaded.';
  }
}

watch(() => [props.type, props.date], load, { immediate: true });

defineExpose({ load });
</script>
