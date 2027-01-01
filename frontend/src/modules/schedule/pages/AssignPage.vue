<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← Back</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Assign rider</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!day" role="status" class="mt-6 text-slate-600">Loading…</p>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">{{ summary }}</p>

    <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
      <div class="grid items-start gap-5 p-6 md:grid-cols-4">
        <ErrorBox v-if="problem" class="md:col-span-4">
          <div>
            <p class="font-semibold">{{ problem.title }}</p>
            <p v-if="problem.text" class="font-normal">{{ problem.text }}</p>
          </div>
          <RouterLink v-if="code" :to="returnTo" class="btn-outline">Go back</RouterLink>
        </ErrorBox>
        <div class="md:col-span-4">
          <FormInput :model-value="deliveries.map((delivery) => delivery.request_code).join(', ')" label="Delivery requests" disabled />
        </div>
        <div class="md:col-span-2">
          <FormInput :model-value="formatDate(date)" label="Delivery date" disabled hint="To use another date, change the date of the delivery first." />
        </div>
        <FormSelect v-model="form.slot_from" label="Time slot from *" :error="errors.slot_from?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="time in day.times.slice(0, -1)" :key="time" :value="time">{{ time }}</option>
        </FormSelect>
        <FormSelect v-model="form.slot_to" label="Time slot to *" :error="errors.slot_to?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="time in day.times.slice(1)" :key="time" :value="time" :disabled="Boolean(form.slot_from) && time <= form.slot_from">{{ time }}</option>
        </FormSelect>

        <fieldset class="min-w-0 md:col-span-4">
          <legend class="text-sm font-semibold text-slate-800">Rider *</legend>
          <div v-if="!day.riders.length" class="mt-2 text-sm">No active riders. Add a rider first.</div>
          <div v-else class="card relative mt-2 overflow-x-auto" :class="errors.rider_id && 'border-2 border-red-800'">
            <table class="data-table">
              <thead>
                <tr>
                  <th scope="col">Choose</th><th scope="col">Rider name</th><th scope="col">Rider type</th>
                  <th scope="col">Available now<span class="block text-xs font-normal">Set by the rider</span></th>
                  <th scope="col">Deliveries on {{ formatDate(date) }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="rider in day.riders" :key="rider.id" :class="!canGetDeliveries(rider) && 'bg-slate-100 text-slate-500'">
                  <td>
                    <input
                      v-model="form.rider_id"
                      type="radio"
                      name="rider_id"
                      :value="rider.id"
                      :disabled="!canGetDeliveries(rider)"
                      :aria-label="rider.full_name"
                      class="h-4.5 w-4.5 cursor-pointer accent-brand-600 disabled:cursor-default"
                    />
                  </td>
                  <td>
                    {{ rider.full_name }}<span class="block text-slate-600">{{ rider.rider_code }}</span>
                    <span v-if="rider.is_pin_locked" class="block font-medium text-red-800">PIN locked</span>
                    <span v-if="cancelledBy.includes(rider.full_name)" class="block text-slate-600">Cancelled this delivery</span>
                  </td>
                  <td>{{ RIDER_TYPES[rider.rider_type] }}</td>
                  <td>{{ availabilityOf(rider) }}</td>
                  <td class="whitespace-nowrap">{{ dayText(rider.deliveries) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <FieldError :message="errors.rider_id?.[0]" />
        </fieldset>
        <p v-if="preview" class="text-sm md:col-span-4">{{ preview }}</p>
      </div>
      <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
        <RouterLink :to="returnTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Assign rider' }}</button>
      </div>
    </form>
  </template>
</template>

<script setup>
import { computed, nextTick, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { cancellationOf } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { RIDER_TYPES } from '@/modules/riders/labels';
import { availabilityOf, canGetDeliveries, dayText, deliveriesText } from '@/modules/schedule/labels';
import { scheduleService } from '@/modules/schedule/services/scheduleService';
import { useAssignSelectionStore } from '@/modules/schedule/stores/assignSelection';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const { query } = useRoute();
const router = useRouter();
const flash = useFlashStore();
const selection = useAssignSelectionStore();

const deliveries = ref([]);
const list = ref(null);
const day = ref(null);
const loadError = ref('');
const formElement = ref(null);
const form = reactive({ slot_from: '', slot_to: '', rider_id: '' });

const date = computed(() => deliveries.value[0]?.delivery_date ?? '');
const returnTo = computed(() => {
  if (query.list) return { name: 'delivery-list', params: { id: query.list } };
  if (query.delivery && query.from !== 'schedule') return { name: 'delivery', params: { id: query.delivery } };
  if (query.delivery) return { name: 'schedule', query: date.value ? { date: date.value } : {} };
  return selection.returnTo ?? { name: 'schedule' };
});

const cancelledBy = computed(() => deliveries.value.map((delivery) => cancellationOf(delivery)?.rider).filter(Boolean));
const summary = computed(() => {
  const types = new Set(deliveries.value.map(({ delivery_type: type }) => type));
  const type = types.size > 1 ? 'Normal and same day' : types.has('same_day') ? 'Same day' : 'Normal';
  const [only] = deliveries.value;
  const what = deliveries.value.length === 1 ? `${only.request_code} · ${only.patient.full_name}` : `${deliveries.value.length} deliveries selected`;
  return [what, type, formatDate(date.value), deliveries.value.length === 1 && cancelledBy.value[0] && `cancelled by ${cancelledBy.value[0]}`].filter(Boolean).join(' · ');
});
const preview = computed(() => {
  const rider = day.value.riders.find(({ id }) => id === form.rider_id);
  return rider && form.slot_from && form.slot_to
    ? `${rider.full_name} gets ${deliveriesText(deliveries.value.length)} on ${formatDate(date.value)}, ${form.slot_from}–${form.slot_to}.`
    : '';
});

async function chosenDeliveries() {
  if (query.list) {
    list.value = (await deliveryListService.get(query.list)).data.data.list;
    return list.value.deliveries;
  }
  return query.delivery ? [(await deliveryService.get(query.delivery)).data.data.delivery] : selection.deliveries;
}

async function load() {
  loadError.value = '';
  try {
    deliveries.value = (await chosenDeliveries()).filter(({ status }) => status === 'scheduled');
    // After a reload, or when a colleague was faster.
    if (!deliveries.value.length) return router.replace(returnTo.value);

    day.value = (await scheduleService.riders(date.value)).data.data;
    // After a cancellation, the old slot is filled in.
    const slots = new Set(deliveries.value.map(({ slot }) => `${slot?.from ?? ''}|${slot?.to ?? ''}`));
    if (slots.size === 1) [form.slot_from, form.slot_to] = [...slots][0].split('|');
  } catch (error) {
    loadError.value = error.errors?.date ? 'The delivery date has passed. Change the date first.' : 'The form could not be loaded. Try again.';
  }
}

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await scheduleService.assign({
    ...form,
    deliveries: deliveries.value.map(({ id, version }) => ({ id, version })),
  });
  const rider = day.value.riders.find(({ id }) => id === form.rider_id);
  flash.showOnNextPage(list.value ? `${rider.full_name} is assigned to ${list.value.list_code}` : data.message);
  await router.push(returnTo.value);
});

const problem = computed(() => {
  if (message.value) return { title: message.value };
  const deliveryError = Object.entries(errors.value).find(([field]) => field.startsWith('deliveries'))?.[1][0];
  if (deliveryError) return { title: 'Nothing is assigned', text: deliveryError };
  return Object.keys(errors.value).length ? { title: 'Nothing is assigned', text: 'Choose the time slot and one available rider.' } : null;
});

async function save() {
  await submit();
  await nextTick();
  if (problem.value) formElement.value?.scrollIntoView();
}

load();
</script>
