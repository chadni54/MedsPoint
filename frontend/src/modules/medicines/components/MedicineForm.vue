<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-6">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-6">
        <div>
          <p class="font-semibold">The medicine is not saved</p>
          <p class="font-normal">{{ message || 'Complete the marked fields.' }}</p>
        </div>
      </ErrorBox>
      <div class="md:col-span-3">
        <FormInput v-model="form.name" label="Medicine name *" autocomplete="off" maxlength="150" placeholder="For example Atorvastatin" :error="errors.name?.[0]" />
      </div>
      <div class="md:col-span-3">
        <FormInput v-model="form.product_name" label="Product name *" autocomplete="off" maxlength="150" placeholder="Name on the pack" :error="errors.product_name?.[0]" />
      </div>
      <div class="md:col-span-2">
        <FormInput v-model="form.strength" label="Strength *" autocomplete="off" maxlength="50" placeholder="For example 20 mg" :error="errors.strength?.[0]" />
      </div>
      <div class="md:col-span-2">
        <FormSelect v-model="form.dosage_form" label="Dosage form *" :error="errors.dosage_form?.[0] ?? (asksForUnit ? '' : errors.unit?.[0])" @change="formChanged">
          <option value="" disabled>Select dosage form</option>
          <option v-for="(choice, value) in DOSAGE_FORMS" :key="value" :value="value">{{ choice.label }}</option>
        </FormSelect>
      </div>
      <div class="md:col-span-2">
        <FormInput
          v-model="form.pack_size"
          label="Pack size *"
          inputmode="numeric"
          autocomplete="off"
          maxlength="5"
          :hint="form.unit && form.unit !== 'packs' ? `How many ${form.unit} are in one box.` : ''"
          :error="errors.pack_size?.[0]"
        />
      </div>
      <div v-if="asksForUnit" class="md:col-span-6">
        <FormSelect v-model="form.unit" label="Counted in *" hint="What a quantity on an order counts." :error="errors.unit?.[0]">
          <option value="" disabled>Select unit</option>
          <option v-for="unit in units" :key="unit" :value="unit">{{ unit }}</option>
        </FormSelect>
      </div>
      <div class="md:col-span-3">
        <FormInput v-model="form.rxweb_product_ref" label="RXWeb product reference" autocomplete="off" maxlength="50" placeholder="Copy the code if you have it" :error="errors.rxweb_product_ref?.[0]" />
      </div>
      <div class="md:col-span-3">
        <FormInput v-model="form.dmd_code" label="dm+d code" inputmode="numeric" autocomplete="off" maxlength="30" placeholder="Copy the code if you have it" :error="errors.dmd_code?.[0]" />
      </div>
      <div class="md:col-span-3">
        <FormSelect v-model="form.status" label="Product status *" :error="errors.is_active?.[0]">
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </FormSelect>
      </div>
      <p class="text-sm text-slate-600 md:col-span-6">{{ medicine ? 'An inactive medicine cannot be chosen for a new order.' : 'Medspoint creates the product ID when you save.' }}</p>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="medicine ? { name: 'medicine', params: { id: medicine.id } } : { name: 'medicines' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : medicine ? 'Save changes' : 'Save medicine' }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { DOSAGE_FORMS, titleOf } from '@/modules/medicines/labels';
import { MEDICINE_UNITS, medicineService } from '@/modules/medicines/services/medicineService';
import { useFlashStore } from '@/stores/flash';

const TEXTS = ['name', 'product_name', 'strength', 'dosage_form', 'unit', 'pack_size', 'rxweb_product_ref', 'dmd_code'];
// Medicines from before the wireframes can miss these.
const LATER_FIELDS = ['product_name', 'strength', 'dosage_form', 'pack_size'];

// Without a medicine, the form adds a new one.
const props = defineProps({ medicine: { type: Object, default: null } });

const router = useRouter();
const flash = useFlashStore();
const formElement = ref(null);
const before = Object.fromEntries(TEXTS.map((field) => [field, String(props.medicine?.[field] ?? '')]));
const form = reactive({ ...before, status: props.medicine?.is_active === false ? 'inactive' : 'active' });
const { allowLeaving } = useUnsavedChanges(form);

const fitting = computed(() => DOSAGE_FORMS[form.dosage_form]?.units ?? []);
// The unit of this medicine stays in the list, because it may be fixed.
const units = computed(() => MEDICINE_UNITS.filter((unit) => fitting.value.length === 0 || unit === 'packs' || unit === form.unit || fitting.value.includes(unit)));
/** A tablet is counted in tablets, so nobody has to choose. */
const asksForUnit = computed(() => Boolean(form.dosage_form) && !(fitting.value.length === 1 && fitting.value[0] === form.unit));

function formChanged() {
  // A unit that fits stays, because it cannot change once the medicine is used.
  if (form.unit === 'packs' || fitting.value.includes(form.unit)) return;
  form.unit = fitting.value[0] ?? '';
}

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { status, ...payload } = form;
  // So that an old medicine can still be made inactive.
  if (props.medicine) LATER_FIELDS.filter((field) => !before[field] && !payload[field].trim()).forEach((field) => delete payload[field]);
  payload.is_active = status === 'active';

  const { data } = await (props.medicine ? medicineService.update(props.medicine.id, payload) : medicineService.add(payload));
  const { medicine } = data.data;
  allowLeaving();
  if (props.medicine) flash.showOnNextPage(`${titleOf(medicine)} is updated`);
  else flash.showOnNextPage(`${titleOf(medicine)} is added`, medicine.is_active ? 'Staff can now choose it in an order.' : '');
  await router.push({ name: 'medicine', params: { id: medicine.id } });
});

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
