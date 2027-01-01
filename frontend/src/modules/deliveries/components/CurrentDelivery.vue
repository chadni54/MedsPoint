<template>
  <p v-if="loadError" class="mt-3 font-medium text-red-800">{{ loadError }}</p>
  <p v-else-if="open === null" role="status" class="mt-3 text-slate-600">Loading…</p>
  <p v-else-if="!current" class="mt-3">None</p>
  <template v-else>
    <p class="mt-3">
      <RouterLink :to="{ name: 'delivery', params: { id: current.id } }" class="text-link">{{ current.request_code }}</RouterLink> · {{ TYPES[current.delivery_type] }} · {{ formatDate(current.delivery_date) }}
    </p>
    <p v-if="current.has_passed" class="mt-1 font-medium text-red-800">The delivery date has passed.</p>
    <p class="mt-1">Status: {{ STATUSES[current.status] }}, {{ since(current.status_changed_at) }}</p>
    <p class="mt-1">Rider: {{ riderOf(current) }}</p>
    <p v-if="current.note" class="mt-1 break-words">Note: {{ current.note }}</p>
    <p v-if="total > 1" class="mt-1 text-slate-600">{{ total - 1 }} more open {{ total === 2 ? 'delivery' : 'deliveries' }}</p>
  </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { STATUSES, TYPES, mostUrgent, riderOf, since } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { formatDate } from '@/utils/format';

/** The Current delivery card of the patient record. */
const props = defineProps({ patientId: { type: String, required: true } });

const open = ref(null);
const total = ref(0);
const loadError = ref('');
const current = computed(() => mostUrgent(open.value));

onMounted(async () => {
  try {
    const { data } = await deliveryService.search({ patient_id: props.patientId, only_open: true });
    open.value = data.data.deliveries;
    total.value = data.data.meta.total;
  } catch {
    loadError.value = 'The delivery could not be loaded.';
  }
});
</script>
