<template>
  <RouterLink :to="{ name: 'order', params: { id } }" class="text-link text-sm">← {{ order?.order_code ?? 'Order' }}</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!order" role="status" class="mt-6 text-slate-600">Loading order…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">Edit order {{ order.order_code }}</h1>
    <p class="mt-1 text-sm text-slate-600">Copy the details from RXWeb. RXWeb is not linked to Medspoint.</p>
    <ErrorBox v-if="order.status !== 'received'" class="mt-5">Dispensing has started, so this order cannot be edited any more.</ErrorBox>
    <OrderForm v-else :order="order" />
  </template>
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import OrderForm from '@/modules/orders/components/OrderForm.vue';
import { useOrder } from '@/modules/orders/composables';

const props = defineProps({ id: { type: String, required: true } });
const { order, loadError, load } = useOrder(() => props.id);
</script>
