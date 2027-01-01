<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
        <div>
          <p class="font-semibold">The stock is not updated</p>
          <p class="font-normal">{{ message || errors.request_id?.[0] || 'Complete the marked fields.' }}</p>
        </div>
      </ErrorBox>

      <fieldset class="md:col-span-2">
        <legend class="text-sm font-semibold text-slate-800">Change *</legend>
        <div class="mt-1.5 grid gap-3 sm:grid-cols-3">
          <label
            v-for="(type, value) in types"
            :key="value"
            class="flex items-start gap-2.5 rounded-md border p-3 text-sm"
            :class="[form.type === value ? 'border-brand-600' : 'border-slate-300', type.isDisabled ? 'text-slate-500' : 'cursor-pointer']"
          >
            <input v-model="form.type" type="radio" name="type" :value="value" :disabled="type.isDisabled" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" @change="clear" />
            <span><span class="font-medium">{{ type.label }}</span><span class="block text-slate-600">{{ type.isDisabled ? 'There is no stock' : type.hint }}</span></span>
          </label>
        </div>
      </fieldset>

      <div v-if="form.type !== 'in'" class="md:col-span-2">
        <FormSelect v-model="form.batch_id" label="Batch *" :error="errors.batch_id?.[0]">
          <option value="" disabled>Select batch</option>
          <option v-for="choice in medicine.batches" :key="choice.id" :value="choice.id">{{ batchName(choice) }} · {{ expiry(choice) }}{{ choice.is_expired ? ' (expired)' : '' }} · {{ inBoxes(choice.quantity, medicine) }}</option>
        </FormSelect>
      </div>

      <div>
        <div class="grid gap-4" :class="hasLoose && 'grid-cols-2'">
          <FormInput
            v-model="form.boxes"
            :label="`${isCorrection ? 'Counted' : 'Number of'} ${medicine.box_size ? 'boxes' : medicine.unit} *`"
            inputmode="numeric"
            autocomplete="off"
            maxlength="7"
            placeholder="Enter a number"
            :invalid="Boolean(quantityError)"
          />
          <FormInput v-if="hasLoose" v-model="form.loose" :label="`Loose ${medicine.unit}`" inputmode="numeric" autocomplete="off" maxlength="7" placeholder="0" :invalid="Boolean(quantityError)" />
        </div>
        <p v-if="hasLoose" class="mt-1.5 text-sm text-slate-600">A box has {{ medicine.box_size }} {{ medicine.unit }}. Loose ones are from an opened box.</p>
        <FieldError :message="quantityError" />
      </div>
      <FormInput v-model="form.happened_on" label="Date *" type="date" :min="addDays(today, -DAYS_BACK)" :max="today" :error="errors.happened_on?.[0]" />

      <template v-if="form.type === 'in'">
        <FormInput v-model="form.batch_number" label="Batch number *" autocomplete="off" maxlength="50" :error="errors.batch_number?.[0]" />
        <FormInput v-model="form.expires_on" label="Expiry date *" type="date" hint="Only a month on the pack? Use its last day." :error="errors.expires_on?.[0]" />
      </template>
      <div v-else class="md:col-span-2">
        <FormSelect v-model="form.reason" label="Reason *" :error="errors.reason?.[0]">
          <option value="" disabled>Select reason</option>
          <option v-for="(label, value) in reasons" :key="value" :value="value">{{ label }}</option>
        </FormSelect>
      </div>
      <div class="md:col-span-2">
        <FormInput v-model="form.note" :label="form.type !== 'in' && form.reason === 'other' ? 'Note *' : 'Note'" autocomplete="off" maxlength="500" hint="Do not write patient names here." :error="errors.note?.[0]" />
      </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-6">
      <p role="status" class="text-sm font-medium"><template v-if="newStock !== null">New stock: {{ inBoxes(newStock, medicine) }}</template></p>
      <div class="flex gap-3">
        <RouterLink :to="returnTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save stock' }}</button>
      </div>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { CORRECTION_REASONS, OUT_REASONS, batchName, expiry, inBoxes } from '@/modules/inventory/labels';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { useFlashStore } from '@/stores/flash';
import { addDays, ukToday } from '@/utils/format';
import { newUuid } from '@/utils/uuid';

// The API has the same limit.
const DAYS_BACK = 30;

const props = defineProps({
  medicine: { type: Object, required: true },
  startType: { type: String, default: 'in' },
  // The ID of a batch that is chosen already.
  startBatch: { type: String, default: '' },
});
// Asks the page for the numbers of now.
const emit = defineEmits(['reload']);

const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const formElement = ref(null);
const today = ukToday();
const returnTo = { name: 'inventory-medicine', params: { id: props.medicine.id } };

const wanted = props.medicine.batches.find(({ id }) => id === props.startBatch);
const only = props.medicine.batches.length === 1 ? props.medicine.batches[0] : null;
const form = reactive({
  type: props.medicine.batches.length ? props.startType : 'in',
  boxes: '',
  loose: '',
  happened_on: today,
  batch_id: (wanted ?? only)?.id ?? '',
  batch_number: '',
  expires_on: '',
  reason: wanted?.is_expired ? 'expired' : '',
  note: '',
});
const { allowLeaving } = useUnsavedChanges(form);
// One ID for this form, so that saving again after a lost connection changes the stock once.
const requestId = newUuid();

const types = computed(() => {
  const isDisabled = props.medicine.batches.length === 0;
  return {
    in: { label: 'Stock in', hint: 'Boxes arrived' },
    out: { label: 'Stock out', hint: 'Boxes used or removed', isDisabled },
    ...(authStore.can('inventory.adjust') && { correction: { label: 'Correction', hint: 'The counted number is different', isDisabled } }),
  };
});
const isCorrection = computed(() => form.type === 'correction');
const reasons = computed(() => (isCorrection.value ? CORRECTION_REASONS : OUT_REASONS));
const hasLoose = computed(() => props.medicine.box_size > 1);
const batch = computed(() => props.medicine.batches.find(({ id }) => id === form.batch_id));

/** In the unit of the medicine. Null while something else than whole numbers is typed: the server then explains it. */
const quantity = computed(() => {
  const numbers = [form.boxes, hasLoose.value ? form.loose : ''].map((text) => text.trim());
  if (numbers.every((text) => text === '') || numbers.some((text) => !/^\d*$/.test(text))) return null;
  return Number(numbers[0]) * (props.medicine.box_size ?? 1) + Number(numbers[1]);
});

/** Expired stock never counts, so taking it out changes nothing. */
const newStock = computed(() => {
  const { stock_quantity: now } = props.medicine;
  if (quantity.value === null || (quantity.value === 0 && !isCorrection.value)) return null;
  if (form.type === 'in') return now + quantity.value;
  if (!batch.value) return null;
  if (!isCorrection.value && quantity.value > batch.value.quantity) return null;
  if (batch.value.is_expired) return now;
  return isCorrection.value ? now - batch.value.quantity + quantity.value : now - quantity.value;
});

// The number that this person saw. The server refuses if an order took stock since then.
const seen = ref(batch.value?.quantity ?? 0);
const conflict = ref('');
watch(
  () => form.batch_id,
  () => {
    seen.value = batch.value?.quantity ?? 0;
    conflict.value = '';
  },
);
watch(
  () => form.type,
  () => {
    if (!Object.hasOwn(reasons.value, form.reason)) form.reason = '';
  },
);

function send() {
  const common = { happened_on: form.happened_on, note: form.note, request_id: requestId };
  const { id } = props.medicine;
  if (form.type === 'in') return inventoryService.stockIn(id, { ...common, quantity: quantity.value, batch_number: form.batch_number, expires_on: form.expires_on });
  if (form.type === 'out') return inventoryService.stockOut(id, { ...common, quantity: quantity.value, batch_id: form.batch_id, reason: form.reason });
  return inventoryService.correct(id, { ...common, counted_quantity: quantity.value, seen_quantity: seen.value, batch_id: form.batch_id, reason: form.reason });
}

const { errors, message, loading, submit, clear: clearErrors } = useFormSubmit(async () => {
  conflict.value = '';
  let response;
  try {
    response = await send();
  } catch (error) {
    if (error.code !== 'STOCK_CHANGED') throw error;
    seen.value = error.errors.quantity;
    conflict.value = `The stock of this batch changed to ${inBoxes(seen.value, props.medicine)} in the meantime. Check your count and save again.`;
    emit('reload');
    return;
  }

  const { medicine, is_no_longer_low: isNoLongerLow } = response.data.data;
  allowLeaving();
  flash.showOnNextPage(`Stock of ${medicine.label} is updated to ${inBoxes(medicine.stock_quantity, medicine)}`, isNoLongerLow ? 'It is no longer low in stock.' : '');
  await router.push(returnTo);
});

const quantityError = computed(() => conflict.value || errors.value.quantity?.[0] || errors.value.counted_quantity?.[0] || '');

function clear() {
  conflict.value = '';
  clearErrors();
}

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
