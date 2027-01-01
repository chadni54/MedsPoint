<template>
  <button
    type="button"
    class="cursor-pointer rounded-md border border-slate-400 px-2 py-0.5 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600"
    :popovertarget="id"
    :aria-label="`Actions for ${patient.full_name}`"
    @click="place"
  >
    <EllipsisHorizontalIcon class="h-5 w-5" aria-hidden="true" />
  </button>
  <!-- A native popover is not cut off by the table, and closes on Escape or a click outside. -->
  <ul
    :id="id"
    ref="menu"
    popover
    class="fixed m-0 w-60 rounded-lg border border-slate-300 bg-white py-1 text-sm shadow-lg"
    @click="menu.hidePopover()"
  >
    <li><RouterLink :to="{ name: 'patient', params: { id: patient.id } }" :class="ITEM">View patient</RouterLink></li>
    <li v-if="authStore.can('patients.edit')">
      <RouterLink :to="{ name: 'patient-edit', params: { id: patient.id } }" :class="ITEM">Edit patient</RouterLink>
    </li>
    <li v-if="authStore.can('gp_requests.edit')">
      <RouterLink v-if="canRequest(patient)" :to="{ name: 'gp-request-add', params: { patientId: patient.id } }" :class="ITEM">Create GP request</RouterLink>
      <button v-else type="button" disabled :title="requestRefusal(patient)" :class="ITEM">Create GP request</button>
    </li>
    <li v-if="authStore.can('orders.edit')">
      <RouterLink v-if="patient.status === 'active'" :to="{ name: 'order-add', query: { patient: patient.id } }" :class="ITEM">Enter prescription order</RouterLink>
      <button v-else type="button" disabled :title="INACTIVE" :class="ITEM">Enter prescription order</button>
    </li>
    <li v-if="authStore.can('deliveries.edit')">
      <!-- Without an address, the form explains what to do. -->
      <RouterLink v-if="patient.status === 'active'" :to="{ name: 'delivery-add', query: { patient: patient.id } }" :class="ITEM">Create delivery request</RouterLink>
      <button v-else type="button" disabled :title="INACTIVE" :class="ITEM">Create delivery request</button>
    </li>
    <li v-if="authStore.can('patients.change_status')">
      <button type="button" :class="ITEM" @click="emit('change-status')">
        {{ patient.status === 'active' ? 'Mark inactive' : 'Make active' }}
      </button>
    </li>
  </ul>
</template>

<script setup>
import { ref, useId } from 'vue';
import { EllipsisHorizontalIcon } from '@heroicons/vue/20/solid';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { INACTIVE, requestRefusal } from '@/modules/patients/labels';

const ITEM =
  'block w-full px-4 py-2 text-left enabled:cursor-pointer hover:bg-slate-100 focus-visible:bg-slate-100 disabled:bg-white disabled:text-slate-500';
const MENU_WIDTH = 240;
const MENU_HEIGHT = 230;

defineProps({ patient: { type: Object, required: true } });
const emit = defineEmits(['change-status']);

const authStore = useAuthStore();
const canRequest = (patient) => !requestRefusal(patient);
const id = useId();
const menu = ref(null);

/** Below the button, or above it when there is no room. */
function place(event) {
  const button = event.currentTarget.getBoundingClientRect();
  const fitsBelow = button.bottom + MENU_HEIGHT < window.innerHeight;

  Object.assign(menu.value.style, {
    left: `${Math.max(8, button.right - MENU_WIDTH)}px`,
    top: fitsBelow ? `${button.bottom + 4}px` : 'auto',
    bottom: fitsBelow ? 'auto' : `${window.innerHeight - button.top + 4}px`,
  });
}
</script>
