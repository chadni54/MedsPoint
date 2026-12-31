<template>
  <div>
    <div class="flex items-baseline justify-between gap-4">
      <label :for="id" class="text-sm font-semibold text-slate-800">{{ label }}</label>
      <slot name="aside" />
    </div>
    <div class="relative mt-1.5">
      <input
        :id="id"
        v-model="model"
        v-bind="$attrs"
        :type="isPassword && visible ? 'text' : type"
        :aria-invalid="invalid || Boolean(error)"
        :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : describedby"
        class="block h-12 w-full rounded-md border bg-white px-3.5 placeholder:text-slate-500 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600 disabled:bg-slate-100 disabled:text-slate-600"
        :class="[invalid || error ? 'border-2 border-red-800' : 'border-slate-500', isPassword && 'pr-24']"
      />
      <button
        v-if="isPassword"
        type="button"
        class="absolute inset-y-1 right-1 flex cursor-pointer items-center gap-1.5 rounded px-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600"
        :aria-label="`${visible ? 'Hide' : 'Show'} ${label.toLowerCase()}`"
        :aria-controls="id"
        @click="visible = !visible"
      >
        <component :is="visible ? EyeSlashIcon : EyeIcon" class="h-4 w-4" aria-hidden="true" />
        {{ visible ? 'Hide' : 'Show' }}
      </button>
    </div>
    <p v-if="hint" :id="`${id}-hint`" class="mt-1.5 text-sm text-slate-600">{{ hint }}</p>
    <FieldError :id="`${id}-error`" :message="error" />
  </div>
</template>

<script setup>
import { computed, ref, useId } from 'vue';
import { EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';
import FieldError from '@/components/ui/FieldError.vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
  label: { type: String, required: true },
  type: { type: String, default: 'text' },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
  // The id of a message shown elsewhere that explains this field.
  describedby: { type: String, default: undefined },
  // Red border without a message of its own.
  invalid: { type: Boolean, default: false },
});

const model = defineModel({ type: String, default: '' });
const id = useId();
const visible = ref(false);
const isPassword = computed(() => props.type === 'password');
</script>
