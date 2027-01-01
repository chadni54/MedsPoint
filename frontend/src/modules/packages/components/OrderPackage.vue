<template>
  <p v-if="item || loadError" class="mt-1">
    Package:
    <RouterLink v-if="item" :to="{ name: 'package', params: { id: item.id } }" class="text-link">{{ item.package_code }}</RouterLink>
    <span v-else class="font-medium text-red-800">{{ loadError }}</span>
  </p>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { packageService } from '@/modules/packages/services/packageService';

/** The link from a packed order to its package. Needs packages.view. */
const props = defineProps({ orderId: { type: String, required: true } });

const item = ref(null);
const loadError = ref('');

onMounted(async () => {
  try {
    const { data } = await packageService.search({ order_id: props.orderId, days: null });
    item.value = data.data.packages[0] ?? null;
  } catch {
    loadError.value = 'could not be loaded.';
  }
});
</script>
