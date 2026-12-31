<template>
  <BaseDialog ref="dialog" title="View email" wide @close="emit('close')">
    <FieldError :message="loadError" />
    <p v-if="!sends && !loadError" role="status" class="mt-4 text-sm text-slate-600">Loading…</p>
    <ol class="mt-4 max-h-[60vh] space-y-5 overflow-y-auto text-sm">
      <li v-for="send in sends" :key="send.id">
        <p class="font-semibold">{{ RESULTS[send.result] }} · {{ formatDateTime(send.finished_at ?? send.created_at) }} · {{ SEND_METHODS[send.method] }} · {{ send.sent_by }}</p>
        <p v-if="send.to_email">To: {{ send.to_email }}</p>
        <p v-if="send.failure_reason" class="text-red-800">{{ FAILURES[send.failure_reason] }}</p>
        <p v-if="send.portal_reference">Portal reference: {{ send.portal_reference }}</p>
        <p v-if="send.note">Note: {{ send.note }}</p>
        <!-- Shown as text, never as HTML. -->
        <pre v-if="send.message_text" class="card mt-2 bg-slate-50 p-4 font-sans break-words whitespace-pre-wrap">{{ send.message_text }}</pre>
      </li>
    </ol>
    <div class="mt-6 flex justify-end"><button type="button" class="btn-outline" @click="dialog.close()">Close</button></div>
  </BaseDialog>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { FAILURES, SEND_METHODS } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { formatDateTime } from '@/utils/format';

const RESULTS = { queued: 'Sending', sent: 'Sent', failed: 'Failed' };

const props = defineProps({ requestId: { type: String, required: true } });
const emit = defineEmits(['close']);

const dialog = ref(null);
const sends = ref(null);
const loadError = ref('');

onMounted(async () => {
  try {
    sends.value = (await gpRequestService.sends(props.requestId)).data.data.sends;
  } catch {
    loadError.value = 'The email could not be loaded.';
  }
});
</script>
