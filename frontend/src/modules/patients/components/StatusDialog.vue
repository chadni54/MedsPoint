<template>
  <ConfirmDialog
    :title="isActive ? `Mark ${patient.full_name} inactive?` : `Make ${patient.full_name} active again?`"
    :confirm-label="isActive ? 'Mark inactive' : 'Make active'"
    :action="save"
    @close="emit('close')"
  >
    <template v-if="isActive">
      The record and history stay in MedsPoint. Reminders for this patient stop. You can make the patient active again later.
      <p v-for="delivery in openDeliveries" :key="delivery.id" class="mt-3 font-medium text-red-800">
        Delivery {{ delivery.request_code }} is still open: {{ DELIVERY_STATUSES[delivery.status] }}. It continues.
      </p>
      <p v-if="deliveryError" class="mt-3 font-medium text-red-800">{{ deliveryError }}</p>
    </template>
    <template v-else>
      New orders and requests are allowed again. Reminders that were stopped do not restart. Plan them again if they are needed.
    </template>
  </ConfirmDialog>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { STATUSES as DELIVERY_STATUSES } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ patient: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
// The title must not change while the dialog closes.
const isActive = props.patient.status === 'active';

// PAT-36: staff must know that a delivery is still on its way.
const openDeliveries = ref([]);
const deliveryError = ref('');

onMounted(async () => {
  if (!isActive || !useAuthStore().can('deliveries.view')) return;
  try {
    const { data } = await deliveryService.search({ patient_id: props.patient.id, only_open: true });
    openDeliveries.value = data.data.deliveries;
  } catch {
    deliveryError.value = 'Open deliveries could not be checked. Look at the Deliveries tab first.';
  }
});

async function save() {
  const { id, full_name: name } = props.patient;

  if (isActive) {
    await patientService.deactivate(id);
    flash.show(`${name} marked inactive`, 'Use the Status filter to see inactive patients.');
  } else {
    await patientService.activate(id);
    flash.show(`${name} is active again`, 'New orders and requests are allowed.');
  }
  emit('saved');
}
</script>
