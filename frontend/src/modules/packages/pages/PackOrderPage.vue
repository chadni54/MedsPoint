<template>
  <RouterLink :to="backTo" class="text-link text-sm">← {{ fromOrder ? 'Order' : 'Packages' }}</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError.text }}
    <RouterLink v-if="loadError.isRefused" :to="orderLink" class="btn-outline">View order</RouterLink>
    <button v-else type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!pack" role="status" class="mt-6 text-slate-600">Loading order…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">Pack order {{ pack.order.order_code }}</h1>
    <p class="mt-1 text-sm text-slate-600">{{ pack.patient.full_name }} · {{ pack.patient.patient_code }} · dispensed on {{ formatDateTime(pack.order.dispensed_at).replace(' ', ' at ') }}</p>

    <ErrorBox v-if="message || Object.keys(errors).length" class="mt-5">
      <div>
        <p class="font-semibold">The package is not ready</p>
        <p class="font-normal">{{ message || 'Correct the marked details, then mark the package ready.' }}</p>
      </div>
    </ErrorBox>

    <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
      <div class="space-y-5 p-6">
        <div class="grid gap-5 md:grid-cols-2">
          <FormInput :model-value="pack.patient.full_name" label="Patient" disabled />
          <FormInput :model-value="pack.order.rxweb_order_ref" label="Prescription reference" disabled />
        </div>

        <div role="group" :aria-labelledby="`${id}-medicines`" :aria-describedby="errors.item_ids ? `${id}-missing` : undefined">
          <p :id="`${id}-medicines`" class="text-sm font-semibold text-slate-800">Medicines in the package *</p>
          <div class="card relative mt-1.5 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr><th scope="col">In package</th><th scope="col">Medicine</th><th scope="col">Quantity</th></tr>
              </thead>
              <tbody>
                <tr v-for="medicine in pack.medicines" :key="medicine.id">
                  <td>
                    <input
                      v-model="form.item_ids"
                      type="checkbox"
                      :value="medicine.id"
                      class="h-4.5 w-4.5 accent-brand-600"
                      :class="isMissing(medicine) && 'outline-2 outline-offset-1 outline-red-800'"
                      :aria-invalid="isMissing(medicine)"
                      :aria-label="`${medicine.label}, ${medicine.quantity_label}`"
                    />
                  </td>
                  <td>{{ medicine.label }}</td>
                  <td class="whitespace-nowrap">{{ medicine.quantity_label }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="errors.item_ids" :id="`${id}-missing`" class="mt-1.5 text-sm font-medium text-red-800">
            Put every medicine in the package, or <RouterLink :to="orderLink" class="underline">go back to the order</RouterLink>.
          </p>
        </div>

        <div class="grid items-start gap-x-5 gap-y-2 md:grid-cols-2">
          <!-- A scanner types Enter after the number. That must not mark the package ready. -->
          <FormInput
            v-model="form.barcode"
            label="Barcode number *"
            autocomplete="off"
            maxlength="50"
            placeholder="Scan or type the barcode"
            :describedby="`${id}-hint`"
            :error="errors.barcode?.[0]"
            @keydown.enter.prevent
          />
          <p :id="`${id}-hint`" class="text-sm text-slate-600 md:mt-9">Attach the barcode to the package, then scan or type the number.</p>
        </div>
      </div>
      <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
        <RouterLink :to="backTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Mark package ready' }}</button>
      </div>
    </form>
  </template>
</template>

<script setup>
import { nextTick, reactive, ref, useId } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { packageService } from '@/modules/packages/services/packageService';
import { useFlashStore } from '@/stores/flash';
import { formatDateTime } from '@/utils/format';

const props = defineProps({ orderId: { type: String, required: true } });

const router = useRouter();
const authStore = useAuthStore();
const flash = useFlashStore();
const id = useId();
const formElement = ref(null);

const fromOrder = useRoute().query.from === 'order';
const orderLink = { name: 'order', params: { id: props.orderId } };
const backTo = fromOrder ? orderLink : { name: 'packages' };

const pack = ref(null);
// { text, isRefused }
const loadError = ref(null);
// Nothing is ticked at the start: staff tick what they put into the package.
const form = reactive({ item_ids: [], barcode: '' });
const { allowLeaving } = useUnsavedChanges(form);

async function load() {
  loadError.value = null;
  try {
    const { data } = await packageService.form(props.orderId);
    pack.value = data.data.form;
  } catch (error) {
    if (error.status === 409) loadError.value = { text: error.message, isRefused: true };
    else loadError.value = { text: error.status === 404 ? 'This order was not found.' : 'The order could not be loaded. Try again.' };
  }
}
load();

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { data } = await packageService.create({ order_id: props.orderId, item_ids: form.item_ids, barcode: form.barcode });

  allowLeaving();
  flash.showOnNextPage(data.message, authStore.can('deliveries.edit') ? 'Next: create the delivery request.' : '');
  // Going back must not open the form of a packed order.
  await router.replace({ name: 'package', params: { id: data.data.package.id } });
});

const isMissing = (medicine) => Boolean(errors.value.item_ids) && !form.item_ids.includes(medicine.id);

async function save() {
  await submit();
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
</script>
