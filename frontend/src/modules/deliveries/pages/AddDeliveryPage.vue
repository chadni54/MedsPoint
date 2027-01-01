<template>
  <RouterLink :to="backTo" class="text-link text-sm">← {{ packageId ? 'Package' : orderId ? 'Order' : startPatientId ? 'Patient' : 'Delivery requests' }}</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Create delivery request</h1>
  <p v-if="choices" class="mt-1 text-sm text-slate-600">For {{ startOrder ? `order ${startOrder.order_code} · package ${startOrder.package_code}` : `${choices.patient.full_name} · ${choices.patient.patient_code}` }}</p>

  <div v-if="!startPatientId" class="card mt-5 p-6">
    <PatientPicker v-model="picked" />
  </div>

  <ErrorBox v-if="choicesError" class="mt-5">
    {{ choicesError }}
    <button type="button" class="btn-outline" @click="loadChoices">Try again</button>
  </ErrorBox>
  <p v-else-if="patientId && !choices" role="status" class="mt-6 text-slate-600">Loading patient…</p>
  <ErrorBox v-else-if="choices && choices.patient.status !== 'active'" class="mt-5">{{ INACTIVE }}</ErrorBox>
  <DeliveryForm
    v-else-if="choices"
    :key="choices.patient.id"
    :choices="choices"
    :start-order="startOrder"
    :cancel-to="backTo"
    :returns-to-patient="Boolean(startPatientId) && !orderId"
  />
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import DeliveryForm from '@/modules/deliveries/components/DeliveryForm.vue';
import { useDeliveryChoices } from '@/modules/deliveries/composables';
import PatientPicker from '@/modules/orders/components/PatientPicker.vue';
import { INACTIVE } from '@/modules/patients/labels';

const { patient: startPatientId = '', order: orderId = '', package: packageId = '' } = useRoute().query;

const picked = ref(null);
const patientId = computed(() => startPatientId || picked.value?.id || '');
const { choices, choicesError, loadChoices } = useDeliveryChoices(() => patientId.value);

// The order of the page that staff came from, or the only one that is ready.
const startOrder = computed(() => {
  const orders = choices.value?.orders ?? [];
  return orders.find(({ id }) => id === orderId) ?? (orders.length === 1 && !orderId ? orders[0] : null);
});

const backTo = computed(() => {
  if (packageId) return { name: 'package', params: { id: packageId } };
  if (orderId) return { name: 'order', params: { id: orderId } };
  return startPatientId ? { name: 'patient', params: { id: startPatientId } } : { name: 'deliveries' };
});
</script>
