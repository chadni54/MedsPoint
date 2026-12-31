<template>
  <!-- GP-16: only a warning. Staff can open the other request or go on. -->
  <WarningBox role="alert" :title="message">
    <RouterLink v-for="request in requests" :key="request.id" :to="{ name: 'gp-request', params: { id: request.id } }" target="_blank" class="mr-3 underline">
      Open {{ request.request_code }}
    </RouterLink>
    <template #action><button type="button" class="btn-outline" :disabled="loading" @click="emit('continue')">Continue</button></template>
  </WarningBox>
</template>

<script setup>
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';

defineProps({
  message: { type: String, required: true },
  requests: { type: Array, required: true },
  loading: { type: Boolean, default: false },
});
const emit = defineEmits(['continue']);
</script>
