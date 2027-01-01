<template>
  <BaseDialog ref="dialog" title="Reminder message" wide @close="emit('close')">
    <p v-if="to" class="mt-1 text-sm break-words text-slate-600">To: {{ to }}</p>
    <div class="max-h-[60vh] overflow-y-auto">
      <section v-for="part in parts" :key="part.text" class="mt-4 text-sm">
        <h3 class="font-semibold">{{ part.title }}</h3>
        <!-- Shown as text, never as HTML. -->
        <pre class="card mt-2 bg-slate-50 p-4 font-sans break-words whitespace-pre-wrap">{{ part.text }}</pre>
      </section>
    </div>
    <p class="mt-3 text-sm text-slate-600">{{ hint || 'Medicine names are left out to protect patient privacy.' }}</p>
    <div class="mt-6 flex justify-end gap-3">
      <button type="button" class="btn-outline" @click="dialog.close()">Close</button>
      <button v-if="canSendAgain" type="button" class="btn-primary" @click="sendAgain">Send again</button>
    </div>
  </BaseDialog>
</template>

<script setup>
import { ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';

defineProps({
  to: { type: String, default: '' },
  // [{ title, text }]
  parts: { type: Array, required: true },
  hint: { type: String, default: '' },
  canSendAgain: { type: Boolean, default: false },
});
const emit = defineEmits(['sendAgain', 'close']);
const dialog = ref(null);

function sendAgain() {
  dialog.value.close();
  emit('sendAgain');
}
</script>
