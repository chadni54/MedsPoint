<template>
  <BaseDialog ref="dialog" persistent :title="`Temporary PIN for ${name}`" @close="emit('close')">
    <p class="mt-2 text-sm text-slate-700">Give this PIN to the rider. It is shown only once.</p>
    <p class="my-5 text-center text-3xl font-semibold tracking-widest">{{ formatPin(pin) }}</p>
    <p class="text-sm text-slate-700">The rider chooses a new PIN at the next log in.</p>
    <div class="mt-6 flex justify-end"><button type="button" class="btn-primary" @click="dialog.close()">Done</button></div>
  </BaseDialog>
</template>

<script setup>
import { ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import { formatPin } from '@/modules/riders/labels';

defineProps({
  name: { type: String, required: true },
  pin: { type: String, required: true },
});
const emit = defineEmits(['close']);
const dialog = ref(null);
</script>
