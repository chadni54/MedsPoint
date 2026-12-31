<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!gpRequest" role="status" class="text-slate-600">Loading GP request…</p>
  <GpRequestForm v-else-if="canEdit" :patient="gpRequest.patient" :request="gpRequest" :review-was-due-on="gpRequest.review_was_due_on" />
</template>

<script setup>
import { computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import GpRequestForm from '@/modules/gp-requests/components/GpRequestForm.vue';
import { useGpRequest } from '@/modules/gp-requests/composables';

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const { gpRequest, loadError, load } = useGpRequest(() => props.id);
const canEdit = computed(() => gpRequest.value.status === 'pending' && !gpRequest.value.is_being_sent);

// An old link to a request that was sent since.
watch(gpRequest, (request) => {
  if (request && !canEdit.value) router.replace({ name: 'gp-request', params: { id: request.id } });
});
</script>
