<template>
  <section class="card p-5 text-sm">
    <h2 class="font-semibold">{{ title }}</h2>
    <ol class="mt-4">
      <li v-for="(step, index) in steps" :key="index" class="relative flex gap-3 pb-4 last:pb-0">
        <span v-if="index < steps.length - 1" class="absolute top-4 bottom-0 left-1.5 w-px bg-slate-300" aria-hidden="true" />
        <span class="mt-1 h-3 w-3 shrink-0 rounded-full border" :class="DOTS[step.state]" aria-hidden="true" />
        <div :class="step.state === 'open' && 'text-slate-600'">
          <p class="font-medium" :class="step.state === 'failed' && 'text-red-800'">{{ step.title }}<span class="sr-only">, {{ SPOKEN[step.state] }}</span></p>
          <p class="break-words text-slate-600">{{ step.text }}</p>
          <p v-if="step.note" class="break-words">{{ step.note }}</p>
        </div>
      </li>
    </ol>
  </section>
</template>

<script setup>
const DOTS = { done: 'border-brand-600 bg-brand-600', failed: 'border-red-800 bg-red-800', open: 'border-slate-500 bg-white' };
const SPOKEN = { done: 'done', failed: 'needs attention', open: 'not reached' };

defineProps({
  // { title, text, note, state: done, failed or open }
  steps: { type: Array, required: true },
  title: { type: String, default: 'Progress' },
});
</script>
