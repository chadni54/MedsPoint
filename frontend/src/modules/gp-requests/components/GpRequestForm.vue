<template>
  <header>
    <h1 class="text-2xl font-semibold">{{ saved ? `GP request ${saved.request_code}` : 'New GP request' }}</h1>
    <p class="mt-1 text-sm text-slate-600">
      {{ saved ? 'Status: Pending. ' : '' }}Check the patient and medicines, then send the request to the GP.
    </p>
  </header>

  <WarningBox v-if="reviewWasDueOn" class="mt-5" :title="`GP review was due on ${formatDate(reviewWasDueOn)}`">
    The GP may reject this request. Ask the patient to book a review with the GP surgery.
  </WarningBox>
  <WarningBox v-if="request?.is_too_early" class="mt-5" :title="`Too early: this medicine lasts until ${formatDate(request.due_date)}`">
    The next request is due from {{ formatDate(request.send_from) }}. Save it as Pending, or send it now if the patient needs it early.
  </WarningBox>

  <form ref="formElement" class="card mt-5 max-w-5xl space-y-6 p-6" novalidate @submit.prevent="save(true)">
    <ErrorBox v-if="message || loadError">
      {{ message || loadError }}
      <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      <button v-else-if="loadError" type="button" class="btn-outline" @click="loadChoices">Try again</button>
    </ErrorBox>
    <OpenRequests v-if="repeats" v-bind="repeats" :loading="loading" @continue="save(isForSending, true)" />

    <div class="grid gap-5 md:grid-cols-3">
      <FormInput :model-value="patient.full_name" label="Patient" disabled />
      <FormInput :model-value="formatNhsNumber(patient.nhs_number)" label="NHS number" disabled />
      <FormSelect v-model="form.source" label="Order from *" :error="errors.source?.[0]">
        <option value="" disabled>Select</option>
        <option v-for="(label, value) in SOURCES" :key="value" :value="value">{{ label }}</option>
      </FormSelect>
    </div>

    <MedicineRows v-model="form.items" :medicines="medicineChoices" :end-dates="endDates" :errors="errors" />

    <div role="radiogroup" aria-labelledby="send-method">
      <p id="send-method" class="text-sm font-semibold text-slate-800">Send to GP by *</p>
      <div class="mt-2 flex flex-wrap gap-x-10 gap-y-3">
        <label v-for="method in METHODS" :key="method.value" class="flex cursor-pointer items-start gap-2.5 text-sm">
          <input v-model="form.send_method" type="radio" name="send_method" :value="method.value" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
          <span>{{ SEND_METHODS[method.value] }}<span class="block text-slate-600">{{ method.hint }}</span></span>
        </label>
      </div>
      <FieldError :message="errors.send_method?.[0]" />
    </div>

    <div class="grid gap-5 md:grid-cols-3">
      <FormSelect v-model="form.gp_surgery_id" label="GP surgery *" :error="errors.gp_surgery_id?.[0]" @change="surgeryChanged">
        <option value="" disabled>Select GP surgery</option>
        <option v-for="surgery in surgeryChoices" :key="surgery.id" :value="surgery.id" :disabled="!surgery.is_active">
          {{ surgery.name }}{{ surgery.is_active ? '' : ' (inactive)' }}
        </option>
      </FormSelect>
      <FormSelect v-model="form.gp_id" label="GP name" :error="errors.gp_id?.[0]">
        <option value="">{{ gpChoices.length ? 'Select GP' : 'No GP saved for this surgery' }}</option>
        <option v-for="gp in gpChoices" :key="gp.id" :value="gp.id">{{ gp.full_name }}</option>
      </FormSelect>
      <FormInput
        v-if="isByEmail"
        v-model="form.gp_email"
        label="GP email (NHSmail) *"
        type="email"
        autocomplete="off"
        maxlength="254"
        :hint="emailDiffers ? 'This changes this request only. Ask an Administrator to correct the surgery.' : ''"
        :error="errors.gp_email?.[0]"
      />
    </div>

    <FormInput
      v-model="form.message_to_gp"
      label="Message to GP"
      autocomplete="off"
      maxlength="500"
      placeholder="Add a short note (optional)"
      :error="errors.message_to_gp?.[0]"
    />

    <div class="flex flex-wrap justify-end gap-3">
      <RouterLink :to="{ name: 'gp-requests' }" class="btn-outline">Cancel</RouterLink>
      <button type="button" class="btn-outline" :disabled="loading" @click="save(false)">Save as Pending</button>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Please wait…' : 'Send to GP' }}</button>
    </div>
  </form>

  <MarkSentDialog v-if="isMarkingSent" :request="saved" @sent="markedSent" @close="isMarkingSent = false" />
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import MarkSentDialog from '@/modules/gp-requests/components/MarkSentDialog.vue';
import MedicineRows, { emptyRow, newRow } from '@/modules/gp-requests/components/MedicineRows.vue';
import OpenRequests from '@/modules/gp-requests/components/OpenRequests.vue';
import WarningBox from '@/modules/gp-requests/components/WarningBox.vue';
import { useOpenPatientRequests } from '@/modules/gp-requests/composables';
import { SEND_METHODS, SOURCES } from '@/modules/gp-requests/labels';
import { gpRequestService } from '@/modules/gp-requests/services/gpRequestService';
import { medicineService } from '@/modules/medicines/services/medicineService';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatNhsNumber } from '@/utils/format';

const METHODS = [
  { value: 'nhsmail', hint: 'Medspoint sends the email' },
  { value: 'gp_portal', hint: 'Staff send it on the GP website, then mark it as sent here' },
];

const props = defineProps({
  // { id, full_name, nhs_number }
  patient: { type: Object, required: true },
  // The Pending request to check. Without it, the form makes a new one from `defaults`.
  request: { type: Object, default: null },
  defaults: { type: Object, default: () => ({}) },
  reviewWasDueOn: { type: String, default: null },
  // The confirmed reminder that this new request follows.
  reminderId: { type: String, default: null },
});

const router = useRouter();
const flash = useFlashStore();
const openPatientRequests = useOpenPatientRequests();
const formElement = ref(null);

const start = props.request ?? props.defaults;
const form = reactive({
  source: start.source ?? '',
  send_method: start.send_method ?? 'nhsmail',
  gp_surgery_id: start.gp_surgery?.id ?? '',
  gp_id: start.gp?.id ?? '',
  gp_email: start.gp_email ?? '',
  message_to_gp: start.message_to_gp ?? '',
  items: start.items?.length
    ? start.items.map((item) => newRow({ name: item.medicine_name, medicine_id: item.medicine_id, quantity: String(item.quantity ?? '') }))
    : [emptyRow()],
});
const { allowLeaving } = useUnsavedChanges(form);

// The request on the server. A new one gets it at the first save, also when sending fails after that.
const saved = ref(props.request);
const isForSending = ref(false);
const allowRepeats = ref(false);
const repeats = ref(null);
const isMarkingSent = ref(false);
const isByEmail = computed(() => form.send_method === 'nhsmail');

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  repeats.value = null;
  if (!(await saveOnServer())) return;

  if (!isForSending.value) {
    flash.showOnNextPage(`GP request ${saved.value.request_code} saved as Pending`);
    await router.push({ name: 'gp-requests' });
  } else if (isByEmail.value) {
    await gpRequestService.send(saved.value.id, saved.value.version);
    // That page waits for the answer of the mail server.
    await router.push({ name: 'gp-request', params: { id: saved.value.id }, state: { justSent: true } });
  } else {
    isMarkingSent.value = true;
  }
});

/** Returns false when staff must first decide something, or when they continue on another page. */
async function saveOnServer() {
  const { items, gp_email: gpEmail, ...values } = form;
  const payload = {
    ...values,
    ...(isByEmail.value ? { gp_email: gpEmail } : {}),
    items: items.map((row) => ({ medicine_id: row.medicine_id, quantity: row.quantity })),
    for_sending: isForSending.value,
    allow_repeats: allowRepeats.value,
  };

  try {
    if (saved.value) {
      const { data } = await gpRequestService.update(saved.value.id, { ...payload, version: saved.value.version });
      saved.value = { ...saved.value, ...data.data.gp_request };
    } else {
      const { data } = await gpRequestService.create({
        ...payload,
        patient_id: props.patient.id,
        ...(props.reminderId ? { reminder_id: props.reminderId } : {}),
      });
      const created = data.data.gp_requests;
      if (created.length > 1) {
        allowLeaving();
        flash.showOnNextPage(data.message, 'The medicines end on different dates, so each group has its own request.');
        await router.push({ name: 'gp-requests' });
        return false;
      }
      saved.value = { ...created[0], requested_at: new Date().toISOString() };
    }
  } catch (error) {
    if (error.code !== 'MEDICINE_ALREADY_REQUESTED') throw error;
    repeats.value = { message: error.message, requests: error.errors.open_requests };
    return false;
  }

  allowLeaving();
  return true;
}

async function save(forSending, continueWithRepeats = false) {
  if (loading.value) return;
  isForSending.value = forSending;
  allowRepeats.value = continueWithRepeats;
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  // Other messages are at the top, and the button is at the bottom.
  else if (message.value || repeats.value) formElement.value?.scrollIntoView();
}

function markedSent() {
  flash.showOnNextPage(
    `GP request ${saved.value.request_code} marked as sent on the GP online portal`,
    'Next: record the decision when the GP replies.',
  );
  openPatientRequests(props.patient.id);
}

function reloadPage() {
  allowLeaving();
  window.location.reload();
}

const medicines = ref([]);
const surgeries = ref([]);
const loadError = ref('');

// A request keeps its own medicines, also when they became inactive or got another name.
const medicineChoices = computed(() => {
  const own = (props.request?.items ?? []).map((item) => ({
    // Product name and dosage form, which a request does not copy.
    ...medicines.value.find(({ id }) => id === item.medicine_id),
    id: item.medicine_id,
    name: item.medicine_name,
    strength: item.strength,
    unit: item.quantity_unit,
  }));
  return [...own, ...medicines.value.filter(({ id, is_active: isActive }) => isActive && !own.some((item) => item.id === id))];
});
const endDates = computed(() => Object.fromEntries((props.request?.items ?? []).map((item) => [item.medicine_id, item.due_date])));

const selectedSurgery = computed(() => surgeries.value.find(({ id }) => id === form.gp_surgery_id));
const surgeryChoices = computed(() => surgeries.value.filter(({ id, is_active: isActive }) => isActive || id === start.gp_surgery?.id));
const gpChoices = computed(() =>
  (selectedSurgery.value?.gps ?? []).filter(({ id, is_active: isActive }) => isActive || id === start.gp?.id),
);
const emailDiffers = computed(() => Boolean(selectedSurgery.value) && form.gp_email.trim().toLowerCase() !== selectedSurgery.value.email);

function surgeryChanged() {
  form.gp_id = '';
  form.gp_email = selectedSurgery.value.email;
}

async function loadChoices() {
  loadError.value = '';
  try {
    const [medicineAnswer, surgeryAnswer] = await Promise.all([medicineService.all(), gpSurgeryService.all()]);
    medicines.value = medicineAnswer.data.data.medicines;
    surgeries.value = surgeryAnswer.data.data.gp_surgeries;
    if (medicines.value.length === 0) loadError.value = 'The medicines list is empty. Ask an Administrator to add medicines.';
  } catch {
    loadError.value = 'The medicines and GP surgeries could not be loaded.';
  }
}

onMounted(loadChoices);
</script>
