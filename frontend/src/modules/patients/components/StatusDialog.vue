<template>
  <ConfirmDialog
    :title="isActive ? `Mark ${patient.full_name} inactive?` : `Make ${patient.full_name} active again?`"
    :confirm-label="isActive ? 'Mark inactive' : 'Make active'"
    :action="save"
    @close="emit('close')"
  >
    <template v-if="isActive">
      The record and history stay in MedsPoint. Reminders for this patient stop. You can make the patient active again later.
    </template>
    <template v-else>
      New orders and requests are allowed again. Reminders that were stopped do not restart. Plan them again if they are needed.
    </template>
  </ConfirmDialog>
</template>

<script setup>
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import { patientService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

const props = defineProps({ patient: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
// The title must not change while the dialog closes.
const isActive = props.patient.status === 'active';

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
