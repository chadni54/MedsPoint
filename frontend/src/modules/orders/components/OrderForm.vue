<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="space-y-6 p-6">
      <ErrorBox v-if="message || loadError">
        {{ message || loadError }}
        <button v-if="code === 'VERSION_CONFLICT' || code === 'WRONG_STATUS'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
        <button v-else-if="loadError && !message" type="button" class="btn-outline" @click="loadChoices">Try again</button>
      </ErrorBox>

      <div role="radiogroup" aria-labelledby="entry-way">
        <p id="entry-way" class="text-sm font-semibold text-slate-800">How did this order come? *</p>
        <div class="mt-2 grid gap-3 md:grid-cols-3">
          <label v-for="(way, value) in ENTRY_WAYS" :key="value" class="flex cursor-pointer items-start gap-2.5 text-sm">
            <input :checked="form.entry_way === value" type="radio" name="entry_way" :value="value" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" @change="chooseWay(value)" />
            <span>{{ way.label }}<span class="block text-slate-600">{{ way.hint }}</span></span>
          </label>
        </div>
        <FieldError :message="errors.entry_way?.[0]" />
      </div>

      <div class="grid items-start gap-5 border-t border-slate-200 pt-6 md:grid-cols-3">
        <PatientPicker v-model="patient" :error="errors.patient_id?.[0]" />
        <div>
          <FormInput v-model="form.rxweb_order_ref" label="RXWeb order ref *" autocomplete="off" maxlength="30" placeholder="As shown in RXWeb" :error="errors.rxweb_order_ref?.[0]" />
          <RouterLink v-if="usedIn" :to="{ name: 'order', params: { id: usedIn.id } }" class="text-link text-sm">Open {{ usedIn.order_code }}</RouterLink>
        </div>
        <FormSelect v-if="isNew" v-model="form.gp" label="GP *" :error="errors.gp_surgery_id?.[0] ?? errors.gp_id?.[0]">
          <option value="" disabled>Select GP</option>
          <option v-for="choice in gpChoices" :key="choice.value" :value="choice.value">{{ choice.label }}</option>
        </FormSelect>
        <FormSelect v-else-if="isGpRepeat" v-model="form.source" label="Requested through *" :error="errors.source?.[0]" @change="sourceChanged">
          <option value="" disabled>Select</option>
          <option v-for="source in ENTRY_WAYS.gp_repeat.sources" :key="source" :value="source">{{ SOURCES[source] }}</option>
        </FormSelect>
        <FormSelect v-else v-model="form.gp_request_id" label="Approved GP request *" :disabled="!patient" :hint="requestHint" :error="errors.gp_request_id?.[0]" @change="fillFromRequest">
          <option value="" disabled>Select</option>
          <option v-for="request in gpRequests" :key="request.id" :value="request.id">{{ request.request_code }} · approved {{ formatDate(request.approved_on) }}</option>
        </FormSelect>

        <FormInput v-model="form.prescription_date" label="Prescription date *" type="date" min="2000-01-01" :max="todayInUk()" :error="errors.prescription_date?.[0]" />
        <FormSelect v-if="isMedspoint" v-model="form.source" label="Ordered by *" :error="errors.source?.[0]">
          <option value="" disabled>Select</option>
          <option v-for="source in ENTRY_WAYS.medspoint_repeat.sources" :key="source" :value="source">{{ SOURCES[source] }}</option>
        </FormSelect>
        <FormSelect v-model="form.prescription_type" label="Prescription type *" :disabled="isErd" :error="errors.prescription_type?.[0]">
          <option v-for="type in isErd ? ['erd'] : ['one_off', 'repeat']" :key="type" :value="type">{{ PRESCRIPTION_TYPES[type] }}</option>
        </FormSelect>
        <p v-if="!isMedspoint" class="self-center text-sm text-slate-600">No GP request is needed in Medspoint.</p>
      </div>

      <OrderMedicineRows v-model="form.items" :medicines="medicineChoices" :errors="errors" />

      <div class="grid items-start gap-5 md:grid-cols-3">
        <label class="flex items-start gap-2.5 text-sm" :class="isErd ? 'text-slate-500' : 'cursor-pointer'">
          <input v-model="form.set_reminder" type="checkbox" :disabled="isErd" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
          <span>Set the next reminder<span class="block text-slate-600">{{ reminderHint }}</span></span>
        </label>
        <FormInput v-model="form.note" class="md:col-span-2" label="Note for the pharmacy team" autocomplete="off" maxlength="500" placeholder="Add a short note (optional)" :error="errors.note?.[0]" />
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="order ? { name: 'order', params: { id: order.id } } : { name: 'orders' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save order' }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { todayInUk } from '@/modules/gp-requests/labels';
import { medicineService } from '@/modules/medicines/services/medicineService';
import OrderMedicineRows, { emptyRow, rowOf } from '@/modules/orders/components/OrderMedicineRows.vue';
import PatientPicker from '@/modules/orders/components/PatientPicker.vue';
import { ENTRY_WAYS, SOURCES, endsOn } from '@/modules/orders/labels';
import { orderService } from '@/modules/orders/services/orderService';
import { PRESCRIPTION_TYPES } from '@/modules/patients/labels';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { useReminderPreview } from '@/modules/reminders/composables';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const props = defineProps({
  // The order to edit. Without it, the form enters a new one.
  order: { type: Object, default: null },
  // For a new order: the patient of the page that staff came from, and an approved request.
  startPatient: { type: Object, default: null },
  gpRequestId: { type: String, default: '' },
});

const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const formElement = ref(null);

/** "<surgery>|<GP>". The GP is empty for a surgery that has none saved. */
const gpValue = (surgery, gp) => (surgery ? `${surgery.id}|${gp?.id ?? ''}` : '');

const patient = ref(props.order?.patient ?? props.startPatient);
const form = reactive({
  entry_way: props.order?.entry_way ?? (props.gpRequestId ? 'medspoint_repeat' : 'new_from_gp'),
  source: props.order?.source ?? '',
  rxweb_order_ref: props.order?.rxweb_order_ref ?? '',
  gp: props.order ? gpValue(props.order.gp_surgery, props.order.gp) : gpValue(props.startPatient?.gp_surgery, props.startPatient?.gp),
  gp_request_id: props.order?.gp_request?.id ?? '',
  prescription_date: props.order?.prescription_date ?? todayInUk(),
  prescription_type: props.order?.prescription_type ?? (props.gpRequestId ? 'repeat' : 'one_off'),
  set_reminder: props.order?.set_reminder ?? Boolean(props.gpRequestId),
  note: props.order?.note ?? '',
  items: props.order ? props.order.items.map(rowOf) : [emptyRow()],
});
const { allowLeaving } = useUnsavedChanges(form);

const isNew = computed(() => form.entry_way === 'new_from_gp');
const isGpRepeat = computed(() => form.entry_way === 'gp_repeat');
const isMedspoint = computed(() => form.entry_way === 'medspoint_repeat');
const isErd = computed(() => isGpRepeat.value && form.source === 'erd_batch');

const reminderHint = computed(() => {
  if (isErd.value) return 'eRD patients get no reminder';
  if (!form.set_reminder) return isNew.value ? 'Tick this if the GP made it a repeat' : 'No reminder is sent for this order';
  if (form.prescription_type === 'one_off') return 'Choose Repeat as the prescription type, or untick this';
  if (!preview.value) return 'The dates come from the Reminder settings';
  if (!preview.value.is_setup_complete) return 'Not created until the Reminder settings are complete';

  const dates = preview.value.reminders.flatMap(({ times }) => times.map((time) => time.sends_on).filter(Boolean)).sort();
  return dates.length ? `First email on ${formatDate(dates[0])}` : 'No reminder: the medicine ends before a message could go';
});

// Only the rows that are filled in. The server works out the dates.
const { preview } = useReminderPreview(() => {
  const medicines = form.items
    .filter((row) => endsOn(row.start_date, row.days_of_supply) && Number(row.days_of_supply) <= 366)
    .map((row) => ({ start_date: row.start_date, days_of_supply: row.days_of_supply }));

  return form.set_reminder && medicines.length && authStore.can('reminders.edit') ? { medicines } : null;
});

function chooseWay(way) {
  form.entry_way = way;
  form.source = '';
  form.prescription_type = way === 'new_from_gp' ? 'one_off' : 'repeat';
  form.set_reminder = way !== 'new_from_gp';
}

function sourceChanged() {
  form.prescription_type = isErd.value ? 'erd' : 'repeat';
  form.set_reminder = !isErd.value;
}

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const [surgeryId, gpId] = form.gp.split('|');
  const payload = {
    entry_way: form.entry_way,
    // The server knows it for a new prescription.
    ...(isNew.value ? { gp_surgery_id: surgeryId, gp_id: gpId || null } : { source: form.source }),
    ...(isMedspoint.value ? { gp_request_id: form.gp_request_id } : {}),
    patient_id: patient.value?.id ?? null,
    rxweb_order_ref: form.rxweb_order_ref,
    prescription_date: form.prescription_date,
    prescription_type: form.prescription_type,
    set_reminder: form.set_reminder,
    note: form.note,
    items: form.items.map((row) => ({
      medicine_id: row.medicine_id,
      quantity: row.quantity,
      days_of_supply: row.days_of_supply,
      start_date: row.start_date,
    })),
  };
  const { data } = await (props.order
    ? orderService.update(props.order.id, { ...payload, version: props.order.version })
    : orderService.create(payload));

  allowLeaving();
  const { id, is_short: isShort } = data.data.order;
  // A short order says on its own page that it waits for stock.
  flash.showOnNextPage(data.message, isShort ? '' : 'Next step: start dispensing.');
  await router.push({ name: 'order', params: { id } });
});

const usedIn = computed(() => (code.value === 'RXWEB_REF_USED' ? errors.value.used_in : null));

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  // Other messages are at the top, and the button is at the bottom.
  else if (message.value || Object.keys(errors.value).length) formElement.value?.scrollIntoView();
}

function reloadPage() {
  allowLeaving();
  if (code.value === 'WRONG_STATUS') router.push({ name: 'order', params: { id: props.order.id } });
  else window.location.reload();
}

const medicines = ref([]);
const surgeries = ref([]);
const gpRequests = ref([]);
const loadError = ref('');
const requestHint = ref('');

const chosenRequest = computed(() => gpRequests.value.find(({ id }) => id === form.gp_request_id));

// The items of a GP request have no product name and dosage form: those come from the list.
const choiceOf = (item) => {
  const listed = medicines.value.find(({ id }) => id === item.medicine_id);
  return {
    id: item.medicine_id,
    name: item.medicine_name,
    strength: item.strength,
    unit: item.quantity_unit,
    product_name: item.product_name ?? listed?.product_name,
    dosage_form: item.dosage_form === undefined ? listed?.dosage_form : item.dosage_form,
    pack_size: listed?.pack_size,
  };
};

/**
 * An order keeps its own medicines, also when they became inactive or got another name. With a
 * GP request, only the medicines that the GP approved can be chosen.
 */
const medicineChoices = computed(() => {
  if (isMedspoint.value && chosenRequest.value) {
    const own = (props.order?.items ?? []).map(choiceOf);
    return chosenRequest.value.items.map((item) => own.find(({ id }) => id === item.medicine_id) ?? choiceOf(item));
  }
  const own = (props.order?.items ?? []).map(choiceOf);
  return [...own, ...medicines.value.filter(({ id, is_active: isActive }) => isActive && !own.some((item) => item.id === id))];
});

const gpChoices = computed(() => {
  const choices = surgeries.value
    .filter(({ is_active: isActive }) => isActive)
    .flatMap((surgery) => {
      const gps = surgery.gps.filter(({ is_active: isActive }) => isActive);
      return gps.length
        ? gps.map((gp) => ({ value: gpValue(surgery, gp), label: `${gp.full_name} · ${surgery.name}` }))
        : [{ value: gpValue(surgery), label: `${surgery.name} (no GP saved)` }];
    });
  // The GP of this order, when it became inactive.
  const own = props.order && gpValue(props.order.gp_surgery, props.order.gp);
  if (own && !choices.some(({ value }) => value === own)) {
    choices.unshift({ value: own, label: [props.order.gp?.full_name, props.order.gp_surgery.name].filter(Boolean).join(' · ') });
  }
  return choices;
});

// A patient's surgery can have GPs while the patient has none, or an inactive one. Then staff must choose.
watch(gpChoices, (choices) => {
  if (choices.length && !choices.some(({ value }) => value === form.gp)) form.gp = '';
});

/** OR-16: only the approved medicines. */
function fillFromRequest() {
  const request = chosenRequest.value;
  if (!request) return;
  form.source = request.source ?? '';
  form.items = request.items.map(rowOf);
}

async function loadRequests() {
  const patientId = patient.value?.id;
  gpRequests.value = [];
  requestHint.value = patientId ? '' : 'Select the patient first.';
  if (!patientId || !isMedspoint.value) return;

  try {
    const { data } = await orderService.approvedGpRequests(patientId, props.order?.id);
    if (patientId !== patient.value?.id) return;
    gpRequests.value = data.data.gp_requests;
    if (gpRequests.value.length === 0) requestHint.value = 'This patient has no approved GP request without an order.';
  } catch {
    if (patientId === patient.value?.id) requestHint.value = 'The GP requests could not be loaded. Choose the patient again.';
  }
}

watch(patient, (chosen) => {
  form.gp_request_id = '';
  form.gp = gpValue(chosen?.gp_surgery, chosen?.gp);
  if (gpChoices.value.length && !gpChoices.value.some(({ value }) => value === form.gp)) form.gp = '';
});
watch([() => patient.value?.id, isMedspoint], loadRequests);

async function loadChoices() {
  loadError.value = '';
  try {
    const [medicineAnswer, surgeryAnswer] = await Promise.all([medicineService.all(), gpSurgeryService.all()]);
    medicines.value = medicineAnswer.data.data.medicines;
    surgeries.value = surgeryAnswer.data.data.gp_surgeries;
    if (medicines.value.length === 0) loadError.value = 'The medicines list is empty. Ask an Administrator to add medicines.';
  } catch {
    loadError.value = 'The medicines and GPs could not be loaded.';
  }
}

onMounted(async () => {
  loadChoices();
  await loadRequests();
  // Opened with "Enter order" on a GP request.
  if (props.gpRequestId && !props.order) {
    form.gp_request_id = gpRequests.value.some(({ id }) => id === props.gpRequestId) ? props.gpRequestId : '';
    fillFromRequest();
  }
});
</script>
