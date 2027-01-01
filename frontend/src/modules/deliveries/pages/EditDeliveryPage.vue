<template>
  <RouterLink :to="{ name: 'delivery', params: { id } }" class="text-link text-sm">← {{ delivery?.request_code ?? 'Delivery request' }}</RouterLink>
  <ErrorBox v-if="loadError || choicesError" class="mt-6">
    {{ loadError || choicesError }}
    <button type="button" class="btn-outline" @click="loadError ? load() : loadChoices()">Try again</button>
  </ErrorBox>
  <p v-else-if="!delivery || !choices" role="status" class="mt-6 text-slate-600">Loading delivery request…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">Edit delivery request {{ delivery.request_code }}</h1>
    <p class="mt-1 text-sm text-slate-600">For order {{ delivery.order.order_code }} · {{ STATUSES[delivery.status] }}</p>
    <ChangeDateForm v-if="canChangeDate" :delivery="delivery" :dates="choices.dates" />
    <ErrorBox v-else-if="delivery.status !== 'scheduled'" class="mt-5">This request cannot be edited any more. It is now: {{ STATUSES[delivery.status] }}.</ErrorBox>
    <DeliveryForm v-else :key="delivery.id" :delivery="delivery" :choices="choices" :cancel-to="{ name: 'delivery', params: { id } }" />
  </template>
</template>

<script setup>
import { computed } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import DeliveryForm from '@/modules/deliveries/components/DeliveryForm.vue';
import { useDelivery, useDeliveryChoices } from '@/modules/deliveries/composables';
import { STATUSES } from '@/modules/deliveries/labels';
import ChangeDateForm from '@/modules/schedule/components/ChangeDateForm.vue';

const props = defineProps({ id: { type: String, required: true } });
const { delivery, loadError, load } = useDelivery(() => props.id);
const { choices, choicesError, loadChoices } = useDeliveryChoices(() => delivery.value?.patient.id);

// With a rider, only the date can change. A same-day delivery is always today.
const canChangeDate = computed(() => delivery.value.status === 'rider_assigned' && delivery.value.delivery_type === 'normal');
</script>
