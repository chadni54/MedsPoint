<template>
  <RouterLink :to="{ name: 'delivery-history' }" class="text-link text-sm">← Delivery history</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!delivery" role="status" class="mt-6 text-slate-600">Loading delivery…</p>
  <template v-if="delivery">
    <header class="mt-3">
      <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ delivery.request_code }} <DeliveryStatus :status="delivery.status" /></h1>
      <p class="mt-1 text-sm text-slate-600">{{ delivery.patient.full_name }} · {{ delivery.order.order_code }} · {{ TYPES[delivery.delivery_type] }}</p>
    </header>
    <div class="mt-5 grid items-start gap-4 text-sm lg:grid-cols-2">
      <div class="space-y-4">
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Delivery</h2>
            <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="text-link">View request</RouterLink>
          </div>
          <p class="mt-3 break-words">Patient: {{ delivery.patient.full_name }} · {{ delivery.patient.patient_code }}</p>
          <p class="mt-1">Rider: {{ delivery.rider?.full_name ?? 'none' }}</p>
          <p class="mt-1">Delivery date: {{ formatDate(delivery.delivery_date) }} · Time slot: {{ slotText(delivery.slot) }}</p>
          <p v-if="delivery.first_attempt_on" class="mt-1">First attempt: {{ formatDate(delivery.first_attempt_on) }}</p>
        </section>
        <section class="card p-5">
          <h2 class="font-semibold">Order and package</h2>
          <!-- Only with the permission to see orders. -->
          <p v-for="(medicine, index) in delivery.medicines" :key="index" class="mt-1 break-words first-of-type:mt-3">Medicine: {{ medicine }}</p>
          <p class="mt-1 first-of-type:mt-3">Package: {{ delivery.package?.package_code ?? 'none' }}</p>
        </section>
      </div>
      <ProgressSteps title="Status history" :steps="delivery.history.map(stepOf)" />
    </div>
  </template>
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { useRecord } from '@/composables/useRecord';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES, slotText } from '@/modules/deliveries/labels';
import { stepOf } from '@/modules/delivery-history/labels';
import { deliveryHistoryService } from '@/modules/delivery-history/services/deliveryHistoryService';
import { formatDate } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });
const { record: delivery, loadError, load } = useRecord(() => props.id, deliveryHistoryService.get, 'delivery');
</script>
