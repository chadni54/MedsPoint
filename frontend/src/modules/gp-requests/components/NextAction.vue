<template>
  <RouterLink :to="action.to ?? { name: action.route, params: { id: request.id } }" :class="action.filled ? 'btn-primary' : 'btn-outline'" class="whitespace-nowrap">
    {{ action.label }}<span class="sr-only"> {{ request.request_code }}</span>
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { canEnterOrder, enterOrder } from '@/modules/gp-requests/labels';

const VIEW = { label: 'View', route: 'gp-request' };

const props = defineProps({
  request: { type: Object, required: true },
  // The patient record shows Record decision as a filled button, and offers Enter order.
  prominent: { type: Boolean, default: false },
});

const authStore = useAuthStore();

const action = computed(() => {
  const { status, is_being_sent: isBeingSent } = props.request;

  if (isBeingSent) return VIEW;
  if (status === 'pending' && authStore.can('gp_requests.edit')) return { label: 'Review and send', route: 'gp-request-review', filled: true };
  if (status === 'email_failed' && authStore.can('gp_requests.edit')) return { label: 'Send again', route: 'gp-request' };
  if (status === 'sent' && authStore.can('gp_requests.decide')) {
    return { label: 'Record decision', route: 'gp-request-decision', filled: props.prominent };
  }
  if (props.prominent && canEnterOrder(props.request) && authStore.can('orders.edit')) {
    return { label: 'Enter order', to: enterOrder(props.request), filled: true };
  }
  return VIEW;
});
</script>
