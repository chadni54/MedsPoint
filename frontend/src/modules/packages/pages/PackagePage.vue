<template>
  <RouterLink :to="{ name: 'packages' }" class="text-link text-sm">← Packages</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!item && !loadError" role="status" class="mt-6 text-slate-600">Loading package…</p>
  <template v-if="item">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ item.package_code }} <OrderStatus :status="item.status" /></h1>
        <p class="mt-1 text-sm text-slate-600">{{ item.patient.full_name }} · ready on {{ formatDateTime(item.ready_at).replace(' ', ' at ') }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="item.status === 'ready' && authStore.can('orders.dispense')" type="button" class="btn-outline" @click="isChanging = true">Change barcode</button>
        <RouterLink v-if="item.delivery && authStore.can('deliveries.view')" :to="{ name: 'delivery', params: { id: item.delivery.id } }" class="btn-outline">View delivery</RouterLink>
        <RouterLink v-if="canCreate" :to="deliveryLink(item)" class="btn-primary">Create delivery request</RouterLink>
      </div>
    </header>

    <div class="mt-5 grid items-start gap-4 text-sm lg:grid-cols-3">
      <div class="grid min-w-0 gap-4 md:grid-cols-2 lg:col-span-2">
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Patient</h2>
            <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'patient', params: { id: item.patient.id } }" class="text-link">View patient</RouterLink>
          </div>
          <p class="mt-3 break-words">{{ item.patient.full_name }} · {{ item.patient.patient_code }}</p>
          <p class="mt-1">NHS {{ formatNhsNumber(item.patient.nhs_number) }}</p>
          <p class="mt-1">{{ formatMobile(item.patient.mobile) }}</p>
        </section>
        <section class="card p-5 break-words">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Order and package</h2>
            <RouterLink v-if="authStore.can('orders.view')" :to="{ name: 'order', params: { id: item.order.id } }" class="text-link">View order</RouterLink>
          </div>
          <p class="mt-3">{{ item.order.order_code }} · RXWeb ref {{ item.order.rxweb_order_ref }}</p>
          <p class="mt-1">Barcode {{ item.barcode }}</p>
          <p v-for="event in barcodeChanges" :key="event.created_at + event.old_barcode" class="mt-1 text-slate-600">
            Was {{ event.old_barcode }} until {{ [formatDateTime(event.created_at), event.done_by].filter(Boolean).join(' · ') }}
          </p>
          <p class="mt-1">
            Delivery request:
            <template v-if="!item.delivery">not created yet</template>
            <RouterLink v-else-if="authStore.can('deliveries.view')" :to="{ name: 'delivery', params: { id: item.delivery.id } }" class="text-link">{{ item.delivery.request_code }}</RouterLink>
            <template v-else>{{ item.delivery.request_code }}</template>
          </p>
        </section>

        <section class="min-w-0 md:col-span-2">
          <h2 class="font-semibold">Medicines in the package</h2>
          <div class="card relative mt-2 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr><th scope="col">Medicine</th><th scope="col">Quantity</th></tr>
              </thead>
              <tbody>
                <tr v-for="medicine in item.medicines" :key="medicine.id">
                  <td>{{ medicine.label }}</td>
                  <td class="whitespace-nowrap">{{ medicine.quantity_label }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
      <ProgressSteps :steps="steps" />
    </div>
    <ChangeBarcodeDialog v-if="isChanging" :item="item" @saved="load" @close="isChanging = false" />
  </template>
</template>

<script setup>
import { computed, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import ProgressSteps from '@/components/ui/ProgressSteps.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { STATUSES as DELIVERY_STATUSES, isOpen } from '@/modules/deliveries/labels';
import OrderStatus from '@/modules/orders/components/OrderStatus.vue';
import ChangeBarcodeDialog from '@/modules/packages/components/ChangeBarcodeDialog.vue';
import { usePackage } from '@/modules/packages/composables';
import { deliveryLink } from '@/modules/packages/labels';
import { formatDate, formatDateTime, formatMobile, formatNhsNumber } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const { item, loadError, load } = usePackage(() => props.id);
const isChanging = ref(false);

// A failed delivery is rescheduled and not created again.
const canCreate = computed(
  () => authStore.can('deliveries.edit') && item.value.status === 'ready' && !(item.value.delivery && isOpen(item.value.delivery)),
);
const barcodeChanges = computed(() => item.value.events.filter(({ event }) => event === 'barcode_changed'));

const steps = computed(() => {
  const { status, delivery, events, next_reminder_on: reminder } = item.value;
  const eventOf = (name) => events.find(({ event }) => event === name);
  const describe = (event) => (event ? [formatDateTime(event.created_at), event.done_by].filter(Boolean).join(' · ') : '');

  return [
    { title: 'Order received', state: 'done', text: describe(eventOf('received')) },
    { title: 'Dispensing', state: 'done', text: `Finished ${describe(eventOf('dispensing_finished'))}` },
    { title: 'Packed', state: 'done', text: `${describe(eventOf('packed'))} · barcode attached` },
    deliveryStep(status, delivery),
    { title: 'Delivered', state: status === 'delivered' ? 'done' : 'open', text: reminder ? `The next reminder is on ${formatDate(reminder)}` : '' },
  ];
});

function deliveryStep(status, delivery) {
  if (delivery?.status === 'returned') return { title: DELIVERY_STATUSES.returned, state: 'failed', text: `${delivery.request_code}. Reschedule it from Returns.` };
  if (status === 'failed') return { title: 'Delivery failed', state: 'failed', text: delivery?.request_code ?? '' };
  if (!delivery) return { title: 'Delivery', state: status === 'ready' ? 'open' : 'done', text: status === 'ready' ? 'Create the delivery request' : '' };

  const text = delivery.status === 'scheduled' ? `Scheduled for ${formatDate(delivery.delivery_date)}` : DELIVERY_STATUSES[delivery.status];
  return { title: 'Delivery', state: status === 'ready' ? 'open' : 'done', text };
}
</script>
