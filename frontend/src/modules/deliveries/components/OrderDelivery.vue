<template>
  <p v-if="loadError" class="self-center text-sm font-medium text-red-800">{{ loadError }}</p>
  <template v-else-if="isLoaded">
    <RouterLink v-if="latest" :to="{ name: 'delivery', params: { id: latest.id } }" class="btn-outline">View delivery</RouterLink>
    <RouterLink v-if="canCreate" :to="{ name: 'delivery-add', query: { patient: order.patient.id, order: order.id } }" class="btn-primary">Create delivery request</RouterLink>
  </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { isOpen } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';

/** The buttons of a packed order. Needs deliveries.view. */
const props = defineProps({ order: { type: Object, required: true } });

const authStore = useAuthStore();
const latest = ref(null);
const isLoaded = ref(false);
const loadError = ref('');

// The newest request is the open one, if there is one. A failed delivery is rescheduled and not created again.
const canCreate = computed(
  () => authStore.can('deliveries.edit') && props.order.status === 'packed' && !(latest.value && isOpen(latest.value)),
);

onMounted(async () => {
  try {
    const { data } = await deliveryService.search({ order_id: props.order.id });
    latest.value = data.data.deliveries[0] ?? null;
    isLoaded.value = true;
  } catch {
    loadError.value = 'The delivery could not be loaded.';
  }
});
</script>
