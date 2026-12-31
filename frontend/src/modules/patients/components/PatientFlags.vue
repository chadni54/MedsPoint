<template>
  <component
    :is="canLink ? 'button' : 'span'"
    v-if="duplicate"
    :type="canLink ? 'button' : undefined"
    :title="canLink ? 'Compare the records' : undefined"
    :class="[FLAG, canLink && 'cursor-pointer hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-red-800']"
    @click="canLink && emit('compare')"
  >
    <ExclamationTriangleIcon class="h-3.5 w-3.5" aria-hidden="true" />Duplicate
  </component>
  <span v-if="noAddress" :class="FLAG"><ExclamationTriangleIcon class="h-3.5 w-3.5" aria-hidden="true" />No address</span>
</template>

<script setup>
import { computed } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import { useAuthStore } from '@/modules/authentication/stores/auth';

const FLAG = 'inline-flex items-center gap-1 rounded border border-red-800 px-1.5 py-0.5 text-xs font-medium whitespace-nowrap text-red-800';

defineProps({
  duplicate: { type: Boolean, default: false },
  noAddress: { type: Boolean, default: false },
});
const emit = defineEmits(['compare']);

const authStore = useAuthStore();
const canLink = computed(() => authStore.can('patients.link'));
</script>
