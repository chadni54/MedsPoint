<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← {{ failure?.delivery.request_code ?? 'Failed delivery' }}</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Reschedule delivery</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!failure || !day" role="status" class="mt-6 text-slate-600">Loading…</p>
  <ErrorBox v-else-if="!canReschedule(failure)" class="mt-5">This delivery cannot be rescheduled now. It is: {{ STATUSES[failure.status] }}.</ErrorBox>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">
      {{ failure.delivery.request_code }} · {{ failure.patient.full_name }} · {{ TYPES[failure.delivery.delivery_type] }} · failed on {{ formatDayOf(failure.attempted_at) }}: {{ REASONS[failure.reason] }}
    </p>
    <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
      <div class="grid items-start gap-5 p-6 md:grid-cols-4">
        <ErrorBox v-if="problem" class="md:col-span-4">
          <div>
            <p class="font-semibold">{{ problem.title }}</p>
            <p v-if="problem.text" class="font-normal">{{ problem.text }}</p>
          </div>
          <RouterLink v-if="code" :to="returnTo" class="btn-outline">Go back</RouterLink>
        </ErrorBox>
        <div class="md:col-span-2">
          <FormInput v-model="form.delivery_date" label="New delivery date *" type="date" :min="ukToday()" :error="errors.delivery_date?.[0]" />
        </div>
        <FormSelect v-model="form.slot_from" label="Time slot from *" :error="errors.slot_from?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="time in day.times.slice(0, -1)" :key="time" :value="time">{{ time }}</option>
        </FormSelect>
        <FormSelect v-model="form.slot_to" label="Time slot to *" :error="errors.slot_to?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="time in day.times.slice(1)" :key="time" :value="time" :disabled="Boolean(form.slot_from) && time <= form.slot_from">{{ time }}</option>
        </FormSelect>

        <div class="md:col-span-3">
          <FormInput
            v-model="form.address"
            label="Delivery address *"
            autocomplete="off"
            maxlength="250"
            hint="For this delivery only. The patient record does not change."
            :error="errors.address?.[0]"
          />
        </div>
        <FormInput v-model="form.postcode" label="Postcode *" autocomplete="off" maxlength="10" :error="errors.postcode?.[0]" />
        <div class="md:col-span-4">
          <FormInput v-model="form.note" label="Note for the rider" autocomplete="off" maxlength="250" hint="Do not write medicine details here." :error="errors.note?.[0]" />
        </div>

        <div class="min-w-0 md:col-span-4" :aria-busy="isLoadingRiders" :class="isLoadingRiders && 'opacity-60'">
          <RiderTable v-model="form.rider_id" :riders="day.riders" :date="day.date" :error="errors.rider_id?.[0]" />
          <p v-if="ridersError" role="alert" class="mt-2 text-sm font-medium text-red-800">{{ ridersError }}</p>
        </div>
        <p v-if="isHandedOver" class="text-sm font-semibold md:col-span-4">{{ failure.rider.full_name }} still has {{ failure.package.package_code }}. It must be handed to the new rider.</p>
        <p v-if="preview" class="text-sm md:col-span-4">{{ preview }}</p>
      </div>
      <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
        <RouterLink :to="returnTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Reschedule' }}</button>
      </div>
    </form>
  </template>
</template>

<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { TYPES } from '@/modules/deliveries/labels';
import { REASONS, STATUSES, canReschedule } from '@/modules/failed-deliveries/labels';
import { failedDeliveryService } from '@/modules/failed-deliveries/services/failedDeliveryService';
import RiderTable from '@/modules/schedule/components/RiderTable.vue';
import { scheduleService } from '@/modules/schedule/services/scheduleService';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDayOf, ukToday } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const flash = useFlashStore();
const returnTo = computed(() => ({ name: 'failed-delivery', params: { id: props.id } }));

const failure = ref(null);
const day = ref(null);
const loadError = ref('');
const ridersError = ref('');
const isLoadingRiders = ref(false);
const formElement = ref(null);
const form = reactive({ delivery_date: '', slot_from: '', slot_to: '', rider_id: '', address: '', postcode: '', note: '' });

const rider = computed(() => day.value.riders.find(({ id }) => id === form.rider_id));
const isHandedOver = computed(() => rider.value && failure.value.status === 'needs_review' && rider.value.id !== failure.value.rider.id);
const preview = computed(() =>
  rider.value && form.delivery_date && form.slot_from && form.slot_to
    ? `${rider.value.full_name} gets this delivery on ${formatDate(form.delivery_date)}, ${form.slot_from}–${form.slot_to}.`
    : '',
);

const ridersOf = async (date) => ({ ...(await scheduleService.riders(date)).data.data, date });

async function load() {
  loadError.value = '';
  try {
    // Until staff choose a date, the numbers are those of today.
    const [found, today] = await Promise.all([failedDeliveryService.get(props.id), ridersOf(ukToday())]);
    const { address, postcode, delivery } = found;
    Object.assign(form, { address, postcode, note: delivery.note ?? '' });
    failure.value = found;
    day.value = today;
  } catch (error) {
    loadError.value = error.status === 404 ? 'This failed delivery was not found.' : 'The form could not be loaded. Try again.';
  }
}

watch(
  () => form.delivery_date,
  async (date) => {
    ridersError.value = '';
    if (!date) return;

    isLoadingRiders.value = true;
    try {
      const found = await ridersOf(date);
      if (date === form.delivery_date) day.value = found;
    } catch (error) {
      // The server says more about a wrong date when staff save.
      if (date === form.delivery_date && !error.errors?.date) ridersError.value = 'The riders of this date could not be loaded. Choose the date again.';
    } finally {
      if (date === form.delivery_date) isLoadingRiders.value = false;
    }
  },
);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const text = preview.value;
  const { data } = await failedDeliveryService.reschedule(props.id, { ...form, version: failure.value.delivery.version });
  flash.showOnNextPage(data.message, text);
  await router.push(returnTo.value);
});

const problem = computed(() => {
  if (message.value) return { title: message.value };
  const fields = Object.keys(errors.value);
  if (!fields.length) return null;
  const isAddress = fields.some((field) => ['address', 'postcode', 'note'].includes(field));
  return { title: 'The delivery is not rescheduled', text: isAddress ? 'Check the marked fields.' : 'Choose the new date, the time slot and one available rider.' };
});

async function save() {
  await submit();
  await nextTick();
  if (problem.value) formElement.value?.scrollIntoView();
}

load();
</script>
