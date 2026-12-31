<template>
  <ErrorBox v-if="loadError">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!gpRequest" role="status" class="text-slate-600">Loading GP request…</p>
  <template v-else-if="canDecide">
    <h1 class="text-2xl font-semibold">Record GP decision</h1>
    <p class="mt-1 text-sm text-slate-600">
      {{ gpRequest.request_code }} · {{ gpRequest.patient.full_name }} · sent to {{ gpName(gpRequest) }} by {{ SEND_METHODS[gpRequest.send_method] }} on
      {{ formatDate(gpRequest.sent_on) }}
    </p>
    <WarningBox v-if="isDecided(gpRequest)" class="mt-5 max-w-5xl" title="You are correcting a saved decision">
      The history keeps the old one.
      <template v-if="gpRequest.copies.length">A new request already exists for the rejected medicines: {{ gpRequest.copies.map((other) => other.request_code).join(', ') }}.</template>
    </WarningBox>

    <form ref="formElement" class="card mt-5 max-w-5xl space-y-6 p-6" novalidate @submit.prevent="save">
      <ErrorBox v-if="message">
        {{ message }}
        <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="load">Reload</button>
      </ErrorBox>
      <fieldset class="min-w-0">
        <legend class="text-sm font-semibold text-slate-800">Decision for each medicine *</legend>
        <div class="card mt-1.5 overflow-x-auto">
          <table class="data-table">
            <thead>
              <tr><th scope="col">Medicine</th><th scope="col">Quantity</th><th scope="col">GP decision</th><th scope="col">Reason if rejected</th></tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in gpRequest.items" :key="item.id">
                <td class="pt-5.5!">{{ item.label }}</td>
                <td class="pt-5.5! whitespace-nowrap">{{ item.quantity_label }}</td>
                <td>
                  <select v-model="form.items[index].decision" :aria-label="`GP decision for ${item.label}`" :aria-invalid="isWrong(index, 'decision')" :class="control(index, 'decision')">
                    <option value="" disabled>Select</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                  </select>
                  <FieldError :message="errors[`items.${index}.decision`]?.[0]" />
                </td>
                <td :class="form.items[index].decision !== 'rejected' && 'pt-5.5!'">
                  <template v-if="form.items[index].decision === 'rejected'">
                    <input v-model="form.items[index].reason" maxlength="200" autocomplete="off" :aria-label="`Reason for ${item.label}`" :aria-invalid="isWrong(index, 'reason')" :class="control(index, 'reason')" />
                    <FieldError :message="errors[`items.${index}.reason`]?.[0]" />
                  </template>
                  <template v-else>—</template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <FieldError :message="errors.items?.[0]" />
      </fieldset>
      <div class="grid gap-5 md:grid-cols-3">
        <FormInput v-model="form.reply_date" label="Date of GP reply *" type="date" :min="gpRequest.sent_on" :max="todayInUk()" :error="errors.reply_date?.[0]" />
        <FormSelect v-model="form.reply_channel" label="Reply received by *" :error="errors.reply_channel?.[0]">
          <option value="" disabled>Select</option>
          <option v-for="(label, value) in REPLY_CHANNELS" :key="value" :value="value">{{ label }}</option>
        </FormSelect>
      </div>
      <FormInput v-model="form.note" label="Note" autocomplete="off" maxlength="500" placeholder="Add a short note (optional)" :error="errors.note?.[0]" />
      <div class="flex justify-end gap-3">
        <RouterLink :to="{ name: 'gp-request', params: { id: gpRequest.id } }" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save decision' }}</button>
      </div>
    </form>
    <p class="mt-4 text-sm text-slate-600">
      If a medicine is approved, the prescription arrives in RXWeb and staff enter the order.<br />If a medicine is rejected, ask the patient to contact the GP.
    </p>
  </template>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { useGpRequest, useOpenPatientRequests } from '@/modules/gp-requests/composables';
import { REPLY_CHANNELS, SEND_METHODS, canStillBeSent, gpName, isDecided, todayInUk } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const CONTROL = 'block h-11 w-full min-w-36 rounded-md border bg-white px-3 focus:outline-2 focus:outline-offset-1 focus:outline-brand-600';

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const flash = useFlashStore();
const openPatientRequests = useOpenPatientRequests();
const { gpRequest, loadError, load } = useGpRequest(() => props.id);
const canDecide = computed(() => !canStillBeSent(gpRequest.value));

const formElement = ref(null);
const form = reactive({ reply_date: '', reply_channel: '', note: '', items: [] });

watch(gpRequest, (request) => {
  if (!request) return;
  if (!canDecide.value) {
    router.replace({ name: 'gp-request', params: { id: request.id } });
    return;
  }
  clear();
  Object.assign(form, {
    reply_date: request.reply_date ?? todayInUk(),
    reply_channel: request.reply_channel ?? request.send_method,
    note: request.decision_note ?? '',
    items: request.items.map((item) => ({
      id: item.id,
      decision: item.decision === 'waiting' ? '' : item.decision,
      reason: item.rejection_reason ?? '',
    })),
  });
}, { flush: 'sync' });

const { errors, message, code, loading, submit, clear } = useFormSubmit(async () => {
  const { data } = await gpRequestService.decide(props.id, {
    ...form,
    version: gpRequest.value.version,
    items: form.items.map(({ reason, ...item }) => (item.decision === 'rejected' ? { ...item, reason } : item)),
  });
  flash.showOnNextPage(
    data.message,
    data.data.gp_request.status === 'rejected'
      ? 'Next: tell the patient and ask them to contact the GP surgery.'
      : 'Next: enter the order when the prescription arrives in RXWeb.',
  );
  await openPatientRequests(gpRequest.value.patient.id);
});

const isWrong = (index, field) => Boolean(errors.value[`items.${index}.${field}`]);
const control = (index, field) => [CONTROL, isWrong(index, field) ? 'border-2 border-red-800' : 'border-slate-500'];

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
