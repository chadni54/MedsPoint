<template>
  <div class="mt-3 flex items-center justify-between text-sm text-slate-600">
    <p>{{ summary }}</p>
    <div v-if="meta.last_page > 1" class="flex gap-3">
      <button type="button" class="btn-outline" :disabled="meta.page <= 1" @click="emit('change', meta.page - 1)">Previous</button>
      <button type="button" class="btn-outline" :disabled="meta.page >= meta.last_page" @click="emit('change', meta.page + 1)">
        Next
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ meta: { type: Object, required: true } });
const emit = defineEmits(['change']);

const summary = computed(() => {
  const { page, per_page: perPage, total } = props.meta;
  if (total === 0) return '0 results';

  const first = (page - 1) * perPage + 1;
  return `Showing ${first}–${Math.min(page * perPage, total)} of ${total}`;
});
</script>
