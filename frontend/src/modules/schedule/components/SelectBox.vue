<template>
  <input type="checkbox" :checked="checked" :disabled="disabled" :aria-label="label" class="h-4.5 w-4.5 cursor-pointer accent-brand-600 disabled:cursor-default" @change="emit('change')" />
</template>

<script setup>
defineProps({
  label: { type: String, required: true },
  checked: { type: Boolean, required: true },
  disabled: { type: Boolean, default: false },
});
const emit = defineEmits(['change']);
</script>
