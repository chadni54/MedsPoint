<template>
  <!-- A native dialog keeps the keyboard inside it, and Escape closes it. -->
  <dialog
    ref="dialog"
    :aria-labelledby="titleId"
    class="m-auto w-full rounded-lg bg-white p-6 shadow-xl backdrop:bg-black/40"
    :class="wide ? 'max-w-4xl' : 'max-w-lg'"
    :closedby="persistent ? 'none' : undefined"
    @cancel="persistent && $event.preventDefault()"
    @close="emit('close')"
  >
    <h2 :id="titleId" class="text-lg font-semibold">{{ title }}</h2>
    <slot />
  </dialog>
</template>

<script setup>
import { onMounted, ref, useId } from 'vue';

// Show it with v-if. The parent removes it when "close" is emitted.
defineProps({
  title: { type: String, required: true },
  wide: { type: Boolean, default: false },
  // Escape does not close it. Only for something that is shown once.
  persistent: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const titleId = useId();
const dialog = ref(null);

onMounted(() => dialog.value.showModal());

defineExpose({ close: () => dialog.value.close() });
</script>
