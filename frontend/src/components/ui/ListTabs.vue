<template>
  <nav :aria-label="label" class="mt-6 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
    <button
      v-for="(title, tab) in tabs"
      :key="tab"
      type="button"
      class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
      :class="tab === open ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
      :aria-current="tab === open ? 'true' : undefined"
      @click="emit('open', tab)"
    >
      {{ title }}<template v-if="counts?.[tab || 'all'] !== undefined"> ({{ counts[tab || 'all'] }})</template>
    </button>
  </nav>
</template>

<script setup>
/** The tabs above a list. An empty tab is "All". */
defineProps({
  label: { type: String, default: 'Stage' },
  // tab => title
  tabs: { type: Object, required: true },
  open: { type: String, required: true },
  // tab => number, or null while loading. A tab can be without one.
  counts: { type: Object, default: null },
});
const emit = defineEmits(['open']);
</script>
