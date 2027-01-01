<template>
  <div v-if="!delivery && choices.open_deliveries.length" class="card mt-5 border-slate-500 bg-slate-50 px-4 py-3 text-sm">
    <p class="font-semibold">This patient already has an active delivery</p>
    <p v-for="open in choices.open_deliveries" :key="open.id" class="text-slate-700">
      <RouterLink v-if="authStore.can('deliveries.view')" :to="{ name: 'delivery', params: { id: open.id } }" class="text-link">{{ open.request_code }}</RouterLink>
      <template v-else>{{ open.request_code }}</template> · {{ STATUSES[open.status] }}
    </p>
    <p class="text-slate-700">Create another only if a separate delivery is needed.</p>
  </div>
  <ErrorBox v-if="isAddressMissing" class="mt-5">
    <div>
      <p class="font-semibold">No address: delivery request blocked</p>
      <p class="font-normal">Copy the address and postcode from RXWeb, then create the request.</p>
    </div>
  </ErrorBox>

  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message" class="md:col-span-2">
        {{ message }}
        <button v-if="code === 'VERSION_CONFLICT' || code === 'WRONG_STATUS'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>

      <!-- The order field shows its own message. -->
      <ErrorBox v-if="errors.order_id && !choosesOrder" class="md:col-span-2">{{ errors.order_id[0] }}</ErrorBox>

      <!-- A class on a field goes to its input, so the full width needs its own element. -->
      <div v-if="choosesOrder" class="md:col-span-2">
        <FormSelect v-model="form.order_id" label="Order *" :disabled="!choices.orders.length" :hint="orderHint" :error="errors.order_id?.[0]">
          <option value="" disabled>{{ choices.orders.length ? 'Select order' : noOrder }}</option>
          <option v-for="order in choices.orders" :key="order.id" :value="order.id">{{ orderLabel(order) }}</option>
        </FormSelect>
      </div>

      <p class="text-sm font-semibold text-slate-800 md:col-span-2">Check these details with RXWeb</p>
      <FormInput :model-value="patient.full_name" label="Patient name" disabled />
      <FormInput :model-value="formatNhsNumber(patient.nhs_number)" label="Patient ID (NHS number)" disabled />
      <FormInput :model-value="formatMobile(patient.mobile)" label="Contact number" disabled />
      <FormInput :model-value="prescriptionRef" label="Prescription reference" disabled placeholder="As shown in RXWeb" />

      <div v-if="choices.addresses.length > 1" class="md:col-span-2">
        <FormSelect v-model="savedAddress" label="Saved addresses">
          <option value="" disabled>Another address</option>
          <option v-for="address in choices.addresses" :key="address.id" :value="address.id">{{ addressLabel(address) }}</option>
        </FormSelect>
      </div>
      <div class="grid items-start gap-5 md:col-span-2 md:grid-cols-4">
        <div class="md:col-span-3">
          <FormInput
            v-model="form.address"
            label="Delivery address *"
            autocomplete="off"
            maxlength="250"
            placeholder="Enter the address"
            hint="For this delivery only. The patient record does not change."
            :error="errors.address?.[0] ?? (hasNoAddress && !form.address.trim() ? 'Add the delivery address.' : '')"
          />
        </div>
        <FormInput
          v-model="form.postcode"
          label="Postcode *"
          autocomplete="off"
          maxlength="10"
          placeholder="Postcode"
          :error="errors.postcode?.[0] ?? (hasNoAddress && !form.postcode.trim() ? 'Add the postcode.' : '')"
        />
      </div>

      <hr class="border-slate-200 md:col-span-2" />
      <div role="radiogroup" :aria-labelledby="typeId">
        <p :id="typeId" class="text-sm font-semibold text-slate-800">Delivery type *</p>
        <div class="mt-2 flex flex-wrap gap-x-10 gap-y-3">
          <label v-for="(hint, type) in TYPE_HINTS" :key="type" class="flex cursor-pointer items-start gap-2.5 text-sm">
            <input v-model="form.delivery_type" type="radio" name="delivery_type" :value="type" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
            <span>{{ TYPES[type] }}<span class="block text-slate-600">{{ hint }}</span></span>
          </label>
        </div>
        <FieldError :message="errors.delivery_type?.[0]" />
      </div>
      <FormInput v-if="isSameDay" key="today" :model-value="sameDayDate" label="Delivery date *" type="date" disabled />
      <FormInput v-else key="date" v-model="form.delivery_date" label="Delivery date *" type="date" :min="choices.dates.first" :max="choices.dates.last" :error="errors.delivery_date?.[0]" />

      <FormInput v-model="form.neighbour_name" label="Neighbour name" autocomplete="off" maxlength="120" placeholder="If not at home (optional)" :error="errors.neighbour_name?.[0]" />
      <FormInput v-model="form.neighbour_door" label="Neighbour door number" autocomplete="off" maxlength="20" placeholder="Optional" :error="errors.neighbour_door?.[0]" />

      <div class="md:col-span-2">
        <FormInput
          v-model="form.note"
          label="Note for the rider"
          autocomplete="off"
          maxlength="250"
          placeholder="For example: ring the side door"
          hint="Riders see the name, address, neighbour and this note. Do not write medicine details here."
          :error="errors.note?.[0]"
        />
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="cancelTo" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading || isBlocked">{{ loading ? 'Saving…' : delivery ? 'Save changes' : 'Create request' }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, reactive, ref, useId } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { STATUSES, TYPES, TYPE_HINTS } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { addressLine } from '@/modules/patients/labels';
import { useFlashStore } from '@/stores/flash';
import { formatDayOf, formatMobile, formatNhsNumber } from '@/utils/format';

const props = defineProps({
  // What staff can choose. Show the form again, with a key, for another patient.
  choices: { type: Object, required: true },
  // The request to edit. Without it, the form creates a new one.
  delivery: { type: Object, default: null },
  // The order that needs no choice. Without it, staff choose one.
  startOrder: { type: Object, default: null },
  cancelTo: { type: Object, required: true },
  // Where a new request goes: to the patient record, or to its own page.
  returnsToPatient: { type: Boolean, default: false },
});

const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const formElement = ref(null);
const typeId = useId();

const { orders, addresses, patient, dates } = props.choices;
const choosesOrder = !props.delivery && !props.startOrder;
// When editing, this is the address that was copied, not the present one of the patient.
const startAddress = props.delivery ?? addresses[0];

const form = reactive({
  order_id: props.startOrder?.id ?? '',
  address: startAddress?.address ?? '',
  postcode: startAddress?.postcode ?? '',
  delivery_type: props.delivery?.delivery_type ?? 'normal',
  delivery_date: props.delivery?.delivery_date ?? dates.normal,
  neighbour_name: props.delivery?.neighbour_name ?? '',
  neighbour_door: props.delivery?.neighbour_door ?? '',
  note: (props.delivery ? props.delivery.note : patient.delivery_note) ?? '',
});
const { allowLeaving } = useUnsavedChanges(form);

// After a failed delivery it can have a later date, and keeps it.
const sameDayDate = props.delivery?.delivery_type === 'same_day' && props.delivery.delivery_date > dates.first ? props.delivery.delivery_date : dates.first;
const isSameDay = computed(() => form.delivery_type === 'same_day');
const hasNoAddress = computed(() => !props.delivery && addresses.length === 0);
const isAddressMissing = computed(() => hasNoAddress.value && !(form.address.trim() && form.postcode.trim()));
const isBlocked = computed(() => isAddressMissing.value || (!props.delivery && orders.length === 0));

const prescriptionRef = computed(() => (props.delivery?.order ?? orders.find(({ id }) => id === form.order_id))?.rxweb_order_ref ?? '');

/** The saved address that is in the fields now. Choosing one fills them in. */
const savedAddress = computed({
  get: () => addresses.find(({ address, postcode }) => address === form.address && postcode === form.postcode)?.id ?? '',
  set: (id) => {
    const { address, postcode } = addresses.find((saved) => saved.id === id);
    Object.assign(form, { address, postcode });
  },
});

const noOrder = props.choices.has_orders ? 'No order is ready for delivery' : 'No order yet';
const orderHint = orders.length === 0 && props.choices.has_orders ? 'Pack an order first. An order with an open delivery request cannot be chosen again.' : '';

function orderLabel({ order_code: orderCode, entered_at: enteredAt, medicines }) {
  const summary = medicines.length > 1 ? `${medicines[0]}, +${medicines.length - 1} more` : medicines[0];
  return [orderCode, formatDayOf(enteredAt), summary].filter(Boolean).join(' · ');
}

function addressLabel(address) {
  const kind = [address.is_primary && 'primary', address.label].filter(Boolean).join(', ');
  return kind ? `${addressLine(address)} (${kind})` : addressLine(address);
}

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const payload = {
    address: form.address,
    postcode: form.postcode,
    delivery_type: form.delivery_type,
    // The server uses today for a same-day delivery.
    ...(isSameDay.value ? {} : { delivery_date: form.delivery_date }),
    neighbour_name: form.neighbour_name,
    neighbour_door: form.neighbour_door,
    note: form.note,
  };
  const { data } = await (props.delivery
    ? deliveryService.update(props.delivery.id, { ...payload, version: props.delivery.version })
    : deliveryService.create({ ...payload, patient_id: patient.id, order_id: form.order_id }));

  allowLeaving();
  flash.showOnNextPage(data.message);
  const { id, patient_id: patientId } = data.data.delivery;
  await router.push(
    props.returnsToPatient ? { name: 'patient', params: { id: patientId }, query: { tab: 'deliveries' } } : { name: 'delivery', params: { id } },
  );
});

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  // Other messages are at the top, and the button is at the bottom.
  else if (message.value) formElement.value?.scrollIntoView();
}

function reloadPage() {
  allowLeaving();
  if (code.value === 'WRONG_STATUS') router.push({ name: 'delivery', params: { id: props.delivery.id } });
  else window.location.reload();
}
</script>
