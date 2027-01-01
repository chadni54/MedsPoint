<template>
  <form ref="formElement" class="card mt-6" novalidate @submit.prevent="save">
    <div class="space-y-8 p-6">
      <ErrorBox v-if="message">
        {{ message }}
        <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>

      <fieldset>
        <legend class="font-semibold">1. Patient</legend>
        <div class="mt-4 grid gap-5 md:grid-cols-2">
          <div>
            <FormInput
              v-model="form.nhs_number"
              label="NHS number *"
              inputmode="numeric"
              autocomplete="off"
              maxlength="14"
              placeholder="10 digits, as in RXWeb"
              :disabled="nhsNumberIsLocked"
              :hint="nhsNumberIsLocked ? 'You can see only the last 4 digits, so you cannot change it.' : ''"
              :invalid="Boolean(numberOwner)"
              :describedby="numberOwner ? 'nhs-number-used' : undefined"
              :error="numberOwner ? '' : errors.nhs_number?.[0]"
            />
            <p v-if="numberOwner" id="nhs-number-used" role="alert" class="mt-1.5 text-sm font-medium text-red-800">
              <ExclamationTriangleIcon class="mr-1 inline h-4 w-4" aria-hidden="true" />This NHS number belongs to
              {{ numberOwner.patient_code }}.
              <RouterLink :to="{ name: 'patient', params: { id: numberOwner.id } }" class="underline">Open that record.</RouterLink>
            </p>
          </div>
          <FormInput v-model="form.full_name" label="Patient name *" autocomplete="off" maxlength="120" placeholder="Full name" :error="errors.full_name?.[0]" />
          <FormInput v-model="form.mobile" label="Mobile number *" type="tel" autocomplete="off" maxlength="25" placeholder="For SMS messages" :error="errors.mobile?.[0]" />
          <FormInput v-model="form.email" label="Email" type="email" autocomplete="off" maxlength="254" placeholder="For reminders and messages" :error="errors.email?.[0]" />
        </div>
      </fieldset>

      <fieldset>
        <legend class="font-semibold">2. Delivery address</legend>
        <p v-if="patient?.addresses.length > 1" class="mt-1 text-sm text-slate-600">
          This is the primary address. Change the others on the patient record.
        </p>
        <div class="mt-4 grid gap-5 md:grid-cols-3">
          <div class="md:col-span-2">
            <FormInput
              v-model="form.address.address"
              label="Address *"
              autocomplete="off"
              maxlength="250"
              placeholder="House number and street, town"
              :error="errors['address.address']?.[0] ?? errors.address?.[0]"
            />
          </div>
          <FormInput v-model="form.address.postcode" label="Postcode *" autocomplete="off" maxlength="10" placeholder="For example, AB1 2CD" :error="errors['address.postcode']?.[0]" />
        </div>
      </fieldset>

      <fieldset>
        <legend class="font-semibold">3. GP and prescription</legend>
        <ErrorBox v-if="surgeriesError" class="mt-4">
          {{ surgeriesError }}
          <button type="button" class="btn-outline" @click="loadSurgeries">Try again</button>
        </ErrorBox>
        <div class="mt-4 grid gap-5 md:grid-cols-3">
          <FormSelect
            v-model="form.gp_surgery_id"
            label="GP surgery *"
            hint="If the surgery is not here, ask an Administrator to add it."
            :error="errors.gp_surgery_id?.[0]"
            @change="form.gp_id = ''"
          >
            <option value="" disabled>Select GP surgery</option>
            <option v-for="surgery in surgeryChoices" :key="surgery.id" :value="surgery.id">{{ nameWithState(surgery.name, surgery) }}</option>
          </FormSelect>
          <FormSelect v-model="form.gp_id" label="GP name" :disabled="!selectedSurgery" :error="errors.gp_id?.[0]">
            <option value="">{{ selectedSurgery && gpChoices.length === 0 ? 'No GP saved for this surgery' : 'Select GP' }}</option>
            <option v-for="gp in gpChoices" :key="gp.id" :value="gp.id">{{ nameWithState(gp.full_name, gp) }}</option>
          </FormSelect>
          <FormInput :model-value="selectedSurgery?.email ?? ''" label="GP email (NHSmail) *" placeholder="Filled from the GP surgery" disabled />
        </div>
        <div role="radiogroup" aria-labelledby="prescription-type" class="mt-5">
          <p id="prescription-type" class="text-sm font-semibold text-slate-800">Prescription type *</p>
          <div class="mt-2 flex flex-wrap gap-x-10 gap-y-3">
            <label v-for="type in TYPES" :key="type.value" class="flex cursor-pointer items-start gap-2.5 text-sm">
              <input v-model="form.prescription_type" type="radio" name="prescription_type" :value="type.value" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
              <span>{{ type.label }}<span v-if="type.hint" class="block text-slate-600">{{ type.hint }}</span></span>
            </label>
          </div>
          <FieldError :message="errors.prescription_type?.[0]" />
        </div>
        <div class="mt-5 grid gap-5 md:grid-cols-3">
          <FormInput v-model="form.rxweb_reference" label="RXWeb patient reference" autocomplete="off" maxlength="30" placeholder="Optional" :error="errors.rxweb_reference?.[0]" />
          <FormInput v-model="form.next_gp_review" label="Next GP review" type="date" min="2000-01-01" max="2099-12-31" :error="errors.next_gp_review?.[0]" />
          <FormInput
            v-model="form.delivery_note"
            label="Delivery note for the rider"
            autocomplete="off"
            maxlength="250"
            placeholder="For example: ring the side door"
            hint="Do not write medicine details here."
            :error="errors.delivery_note?.[0]"
          />
        </div>
        <label class="mt-5 flex cursor-pointer items-start gap-2.5 text-sm">
          <input v-model="form.reminders_allowed" type="checkbox" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
          <span>Send medicine reminders by email<span class="block text-slate-600">Untick this when the patient asks for no reminders. Staff then call the patient.</span></span>
        </label>
        <FieldError :message="errors.reminders_allowed?.[0]" />
      </fieldset>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="cancelTo" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : submitLabel }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { formatMobile, formatNhsNumber } from '@/utils/format';

const TYPES = [
  { value: 'one_off', label: 'One-off' },
  { value: 'repeat', label: 'Repeat', hint: 'Needs a GP request each time' },
  { value: 'erd', label: 'eRD (repeat dispensing)', hint: 'No GP request; NHS releases each batch' },
];

const props = defineProps({
  // The record to edit. Without it, the form adds a patient.
  patient: { type: Object, default: null },
  submitLabel: { type: String, required: true },
  cancelTo: { type: Object, required: true },
  // Receives the form values. It saves them and opens the next page.
  action: { type: Function, required: true },
});

const authStore = useAuthStore();
const formElement = ref(null);
const primaryAddress = props.patient?.addresses.find((address) => address.is_primary);

const form = reactive({
  nhs_number: props.patient ? formatNhsNumber(props.patient.nhs_number) : '',
  full_name: props.patient?.full_name ?? '',
  mobile: props.patient ? formatMobile(props.patient.mobile) : '',
  email: props.patient?.email ?? '',
  address: { address: primaryAddress?.address ?? '', postcode: primaryAddress?.postcode ?? '' },
  gp_surgery_id: props.patient?.gp_surgery.id ?? '',
  gp_id: props.patient?.gp?.id ?? '',
  prescription_type: props.patient?.prescription_type ?? 'repeat',
  next_gp_review: props.patient?.next_gp_review ?? '',
  rxweb_reference: props.patient?.rxweb_reference ?? '',
  delivery_note: props.patient?.delivery_note ?? '',
  reminders_allowed: props.patient?.reminders_allowed ?? true,
});

const nhsNumberIsLocked = computed(() => props.patient !== null && !authStore.can('patients.view_nhs_number'));
const { allowLeaving } = useUnsavedChanges(form);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  // A half-typed date reaches the form as empty. Saving it would remove the old date.
  if (formElement.value.querySelector('input[type="date"]').validity.badInput) {
    throw { errors: { next_gp_review: ['Enter a valid date.'] } };
  }

  const { nhs_number: nhsNumber, ...values } = form;
  await props.action(nhsNumberIsLocked.value ? values : { ...values, nhs_number: nhsNumber }, allowLeaving);
});

const numberOwner = computed(() => (code.value === 'NHS_NUMBER_USED' ? errors.value.patient : null));

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  // A message for the whole form is at the top, and the button is at the bottom.
  else if (message.value) formElement.value?.scrollIntoView();
}

function reloadPage() {
  allowLeaving();
  window.location.reload();
}

const surgeries = ref([]);
const surgeriesError = ref('');
const selectedSurgery = computed(() => surgeries.value.find((surgery) => surgery.id === form.gp_surgery_id));
// Inactive ones cannot be chosen, but a patient who has one keeps it.
const surgeryChoices = computed(() => surgeries.value.filter(({ id, is_active: isActive }) => isActive || id === props.patient?.gp_surgery.id));
const gpChoices = computed(() => (selectedSurgery.value?.gps ?? []).filter(({ id, is_active: isActive }) => isActive || id === props.patient?.gp?.id));
const nameWithState = (name, { is_active: isActive }) => (isActive ? name : `${name} (inactive)`);

async function loadSurgeries() {
  surgeriesError.value = '';
  try {
    surgeries.value = (await gpSurgeryService.all()).data.data.gp_surgeries;
  } catch {
    surgeriesError.value = 'GP surgeries could not be loaded.';
  }
}

onMounted(loadSurgeries);
</script>
