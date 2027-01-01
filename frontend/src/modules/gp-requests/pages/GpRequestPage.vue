<template>
  <RouterLink :to="{ name: 'gp-requests' }" class="text-link text-sm">← GP requests</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!gpRequest && !loadError" role="status" class="mt-6 text-slate-600">Loading GP request…</p>
  <template v-if="gpRequest">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ gpRequest.request_code }} <RequestStatus :request="gpRequest" /></h1>
        <p class="mt-1 text-sm text-slate-600">
          {{ gpRequest.patient.full_name }} · requested on {{ formatDayOf(gpRequest.requested_at)
          }}<template v-if="gpRequest.previous_request">
            · made from
            <RouterLink :to="{ name: 'gp-request', params: { id: gpRequest.previous_request.id } }" class="underline">{{ gpRequest.previous_request.request_code }}</RouterLink>
          </template>
        </p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="gpRequest.last_send" type="button" class="btn-outline" @click="dialog = 'sends'">
          {{ gpRequest.last_send.method === 'nhsmail' ? 'View email' : 'View sending' }}
        </button>
        <template v-if="canEdit && !gpRequest.is_being_sent">
          <RouterLink v-if="gpRequest.status === 'pending'" :to="{ name: 'gp-request-review', params }" class="btn-primary">Review and send</RouterLink>
          <template v-if="gpRequest.status === 'email_failed'">
            <button type="button" class="btn-outline" @click="dialog = 'email'">Edit GP email</button>
            <button type="button" class="btn-outline" @click="dialog = 'portal'">Use GP online portal</button>
            <button type="button" class="btn-primary" :disabled="loading" @click="run(sendAgain)">Send again</button>
          </template>
        </template>
        <RouterLink v-if="canDecide && gpRequest.status === 'sent'" :to="{ name: 'gp-request-decision', params }" class="btn-primary">Record decision</RouterLink>
        <RouterLink v-if="canDecide && isDecided(gpRequest) && !gpRequest.order" :to="{ name: 'gp-request-decision', params }" class="btn-outline">Correct decision</RouterLink>
        <button v-if="canEdit && hasRejection(gpRequest)" type="button" class="btn-outline" :disabled="loading" @click="run(copy)">Create new request</button>
        <RouterLink v-if="canEnterOrder(gpRequest) && authStore.can('orders.edit')" :to="enterOrder(gpRequest)" class="btn-primary">Enter order</RouterLink>
        <RouterLink v-if="gpRequest.order && authStore.can('orders.view')" :to="{ name: 'order', params: { id: gpRequest.order.id } }" class="btn-outline">View order</RouterLink>
      </div>
    </header>

    <div class="mt-5 space-y-4 empty:hidden">
      <ErrorBox v-if="actionError">
        {{ actionError }}
        <button type="button" class="btn-outline" @click="reload">Reload</button>
      </ErrorBox>
      <OpenRequests v-if="repeats" v-bind="repeats" :loading="loading" @continue="run(() => copy(true))" />
      <p v-if="gpRequest.is_being_sent" role="status" class="card bg-slate-50 px-4 py-3 text-sm">
        <span class="font-semibold">Sending the email to {{ gpName(gpRequest) }}.</span> If the mail server does not answer, Medspoint tries again for 15 minutes. You can leave this page.
      </p>
      <WarningBox v-if="gpRequest.status === 'email_failed' && !gpRequest.is_being_sent" title="The email did not reach the GP">
        {{ FAILURES[gpRequest.last_send.failure_reason] }} Check the GP email address and send again, or use the GP online portal.
      </WarningBox>
      <WarningBox v-if="needsToTell" :title="gpRequest.status === 'rejected' ? 'The GP rejected this request' : `The GP rejected ${rejectedNames}`">
        Tell the patient and ask them to contact the GP surgery.
        <template v-if="canDecide" #action><PatientToldButton :request="gpRequest" @saved="load" /></template>
      </WarningBox>
    </div>

    <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
      <div class="grid min-w-0 gap-4 text-sm md:grid-cols-2 lg:col-span-2">
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Patient</h2>
            <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'patient', params: { id: gpRequest.patient.id } }" class="text-link">View patient</RouterLink>
          </div>
          <p class="mt-3">{{ gpRequest.patient.full_name }} · {{ gpRequest.patient.patient_code }}</p>
          <p class="mt-1">NHS {{ formatNhsNumber(gpRequest.patient.nhs_number) }}</p>
          <p class="mt-1">{{ formatMobile(gpRequest.patient.mobile) }}</p>
        </section>
        <section class="card p-5 break-words">
          <h2 class="font-semibold">GP and request</h2>
          <p class="mt-3"><template v-if="gpRequest.gp">{{ gpRequest.gp.full_name }} · </template>{{ gpRequest.gp_surgery.name }}</p>
          <p v-if="gpRequest.gp_email" class="mt-1">{{ gpRequest.gp_email }}</p>
          <p class="mt-1">Order from: {{ SOURCES[gpRequest.source] ?? '—' }}<template v-if="gpRequest.reminder_id && authStore.can('reminders.view')"> · <RouterLink :to="{ name: 'reminder', params: { id: gpRequest.reminder_id } }" class="text-link">View reminder</RouterLink></template></p>
          <p v-if="gpRequest.message_to_gp" class="mt-1">Message: {{ gpRequest.message_to_gp }}</p>
        </section>
        <section class="min-w-0 md:col-span-2">
          <h2 class="font-semibold">Medicines</h2>
          <div class="card mt-2 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr><th scope="col">Medicine</th><th scope="col">Quantity</th><th scope="col">GP decision</th><th scope="col">Reason</th></tr>
              </thead>
              <tbody>
                <tr v-for="item in gpRequest.items" :key="item.id">
                  <td>{{ item.label }}</td>
                  <td>{{ item.quantity_label }}</td>
                  <td>
                    <template v-if="item.decision === 'waiting'">{{ gpRequest.status === 'sent' ? 'Waiting' : 'Not sent' }}</template>
                    <RequestStatus v-else :request="{ status: item.decision }" />
                  </td>
                  <td class="break-words">{{ item.rejection_reason ?? '—' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="gpRequest.reply_channel" class="mt-3 break-words text-slate-600">
            Reply received by {{ REPLY_CHANNELS[gpRequest.reply_channel] }}<template v-if="gpRequest.decision_note">. Note: {{ gpRequest.decision_note }}</template>
          </p>
          <p v-if="gpRequest.copies.length" class="mt-3">
            New request for the rejected medicines:
            <RouterLink v-for="other in gpRequest.copies" :key="other.id" :to="{ name: 'gp-request', params: { id: other.id } }" class="text-link mr-3">{{ other.request_code }}</RouterLink>
          </p>
        </section>
      </div>
      <ProgressList :request="gpRequest" />
    </div>

    <SendsDialog v-if="dialog === 'sends'" :request-id="gpRequest.id" @close="dialog = null" />
    <GpEmailDialog v-if="dialog === 'email'" :request="gpRequest" @saved="emailSaved" @close="dialog = null" />
    <MarkSentDialog v-if="dialog === 'portal'" :request="gpRequest" @sent="markedSent" @close="dialog = null" />
  </template>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import GpEmailDialog from '@/modules/gp-requests/components/GpEmailDialog.vue';
import MarkSentDialog from '@/modules/gp-requests/components/MarkSentDialog.vue';
import OpenRequests from '@/modules/gp-requests/components/OpenRequests.vue';
import PatientToldButton from '@/modules/gp-requests/components/PatientToldButton.vue';
import ProgressList from '@/modules/gp-requests/components/ProgressList.vue';
import RequestStatus from '@/modules/gp-requests/components/RequestStatus.vue';
import SendsDialog from '@/modules/gp-requests/components/SendsDialog.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { useGpRequest, useOpenPatientRequests, usePolling } from '@/modules/gp-requests/composables';
import { FAILURES, REPLY_CHANNELS, SOURCES, canEnterOrder, enterOrder, gpName, hasRejection, isDecided } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { useFlashStore } from '@/stores/flash';
import { formatDayOf, formatMobile, formatNhsNumber } from '@/utils/format';

const NEXT = 'Next: record the decision when the GP replies.';
const POLL_EVERY = 3000;

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const openPatientRequests = useOpenPatientRequests();
const { gpRequest, loadError, load } = useGpRequest(() => props.id);

const params = computed(() => ({ id: gpRequest.value.id }));
const canEdit = computed(() => authStore.can('gp_requests.edit'));
const canDecide = computed(() => authStore.can('gp_requests.decide'));
const needsToTell = computed(() => hasRejection(gpRequest.value) && !gpRequest.value.patient_told_at);
const rejectedNames = computed(() => gpRequest.value.items.filter((item) => item.decision === 'rejected').map((item) => item.label).join(', '));

const dialog = ref(null);
const repeats = ref(null);

// Only the person who pressed Send moves on by itself when the email is accepted.
let isSender = window.history.state?.justSent === true;

usePolling(() => gpRequest.value?.is_being_sent === true, load, POLL_EVERY);

watch(gpRequest, (request) => {
  if (!request || !isSender || request.is_being_sent) return;
  isSender = false;
  // A reload of this page must not move on again.
  window.history.replaceState({ ...window.history.state, justSent: false }, '');
  if (request.status !== 'sent') return;
  flash.showOnNextPage(`GP request ${request.request_code} sent to ${gpName(request)} by NHSmail`, NEXT);
  openPatientRequests(request.patient.id);
});

let action = null;
const { errors, message, loading, submit, clear } = useFormSubmit(() => action());
// The buttons here have no fields, so a problem with one is shown at the top.
const actionError = computed(() => message.value || Object.values(errors.value)[0]?.[0] || '');

function run(newAction) {
  if (loading.value) return;
  action = newAction;
  submit();
}

async function reload() {
  clear();
  await load();
}

async function sendAgain() {
  await gpRequestService.send(gpRequest.value.id, gpRequest.value.version);
  isSender = true;
  await load();
}

async function copy(allowRepeats = false) {
  repeats.value = null;
  try {
    const { data } = await gpRequestService.copy(gpRequest.value.id, allowRepeats === true);
    flash.showOnNextPage(data.message, 'Check it, then send it to the GP.');
    await router.push({ name: 'gp-request-review', params: { id: data.data.gp_requests[0].id } });
  } catch (error) {
    if (error.code !== 'MEDICINE_ALREADY_REQUESTED') throw error;
    repeats.value = { message: error.message, requests: error.errors.open_requests };
  }
}

function emailSaved() {
  flash.show('GP email changed for this request', 'Next: send it again.');
  load();
}

function markedSent() {
  flash.showOnNextPage(`GP request ${gpRequest.value.request_code} marked as sent on the GP online portal`, NEXT);
  openPatientRequests(gpRequest.value.patient.id);
}
</script>
