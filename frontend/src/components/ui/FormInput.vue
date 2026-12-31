<template>
  <div>
    <label :for="id" class="block text-sm font-medium text-slate-700">{{ label }}</label>
    <input
      :id="id"
      v-model="model"
      v-bind="$attrs"
      :aria-invalid="Boolean(error)"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="mt-1 block w-full rounded-lg border bg-white px-3 py-2 text-sm focus:outline-2 focus:outline-brand-600"
      :class="error ? 'border-red-500' : 'border-slate-300'"
    />
    <p v-if="error" :id="`${id}-error`" class="mt-1 text-sm text-red-600">{{ error }}</p>
  </div>
</template>

<script setup>
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });
defineProps({
  label: { type: String, required: true },
  error: { type: String, default: '' },
});

const model = defineModel({ type: String, default: '' });
const id = useId();
</script>
