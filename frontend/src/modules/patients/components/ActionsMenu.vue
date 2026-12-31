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
    <!-- These open when the Orders, GP requests and Deliveries modules are built. -->
    <li v-for="label in ['Enter prescription order', 'Create GP request', 'Create delivery request']" :key="label">
      <button type="button" disabled title="Not available yet" :class="ITEM">{{ label }}</button>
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

const ITEM =
  'block w-full px-4 py-2 text-left enabled:cursor-pointer hover:bg-slate-100 focus-visible:bg-slate-100 disabled:bg-white disabled:text-slate-500';
const MENU_WIDTH = 240;
const MENU_HEIGHT = 230;

defineProps({ patient: { type: Object, required: true } });
const emit = defineEmits(['change-status']);

const authStore = useAuthStore();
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
