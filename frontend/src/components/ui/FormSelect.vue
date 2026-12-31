<template>
  <div>
    <label :for="id" class="block text-sm font-semibold text-slate-800">{{ label }}</label>
    <select
      :id="id"
      v-model="model"
      v-bind="$attrs"
      :aria-invalid="Boolean(error)"
      :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
      class="mt-1.5 block h-12 w-full rounded-md border bg-white px-3 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600 disabled:bg-slate-100 disabled:text-slate-600"
      :class="error ? 'border-2 border-red-800' : 'border-slate-500'"
    >
      <slot />
    </select>
    <p v-if="hint" :id="`${id}-hint`" class="mt-1.5 text-sm text-slate-600">{{ hint }}</p>
    <FieldError :id="`${id}-error`" :message="error" />
  </div>
</template>

<script setup>
import { useId } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';

defineOptions({ inheritAttrs: false });
defineProps({
  label: { type: String, required: true },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
});

const model = defineModel({ type: String, default: '' });
const id = useId();
</script>
