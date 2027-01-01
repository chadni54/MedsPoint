<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← Back</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Reassign delivery</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!riders" role="status" class="mt-6 text-slate-600">Loading…</p>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">
      {{ delivery.request_code }} · {{ delivery.patient.full_name }} · {{ TYPES[delivery.delivery_type] }} · {{ formatDate(delivery.delivery_date) }} · {{ slotText(delivery.slot) }}
    </p>
    <ErrorBox v-if="!current || delivery.status !== 'rider_assigned'" class="mt-5">This delivery cannot be reassigned. It is now: {{ STATUSES[delivery.status] }}.</ErrorBox>
    <form v-else class="card mt-5" novalidate @submit.prevent="submit">
      <div class="grid items-start gap-5 p-6 md:grid-cols-2">
        <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
          <div>
            <p class="font-semibold">{{ message || 'The delivery is not reassigned' }}</p>
            <p v-if="!message" class="font-normal">Choose the new rider and write the reason.</p>
          </div>
          <RouterLink v-if="code" :to="returnTo" class="btn-outline">Go back</RouterLink>
        </ErrorBox>
        <FormInput :model-value="`${current.rider.full_name} · ${RIDER_TYPES[current.rider.rider_type]}`" label="Current rider" disabled />
        <FormSelect v-model="form.rider_id" label="New rider *" :disabled="!others.length" :error="errors.rider_id?.[0]">
          <option value="" disabled>{{ others.length ? 'Choose' : 'No other rider is available' }}</option>
          <option v-for="rider in others" :key="rider.id" :value="rider.id">
            {{ rider.full_name }} · {{ RIDER_TYPES[rider.rider_type] }} · {{ deliveriesText(rider.deliveries.count) }}{{ rider.is_pin_locked ? ' · PIN locked' : '' }}
          </option>
        </FormSelect>
        <div class="md:col-span-2">
          <FormInput v-model="form.reason" label="Reason *" autocomplete="off" maxlength="250" placeholder="Write the reason" :error="errors.reason?.[0]" />
        </div>
        <p class="text-sm md:col-span-2">The date and time slot stay the same. The current rider no longer has the delivery.</p>
      </div>
      <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
        <RouterLink :to="returnTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Reassign' }}</button>
      </div>
    </form>
  </template>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { STATUSES, TYPES, assignmentOf, slotText } from '@/modules/deliveries/labels';
import { deliveryService } from '@/modules/deliveries/services/deliveryService';
import { RIDER_TYPES } from '@/modules/riders/labels';
import { canGetDeliveries, deliveriesText } from '@/modules/schedule/labels';
import { scheduleService } from '@/modules/schedule/services/scheduleService';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const { query } = useRoute();
const router = useRouter();
const flash = useFlashStore();

const delivery = ref(null);
const riders = ref(null);
const loadError = ref('');
const form = reactive({ rider_id: '', reason: '' });

const current = computed(() => assignmentOf(delivery.value));
const others = computed(() => riders.value.filter((rider) => canGetDeliveries(rider) && rider.id !== current.value?.rider.id));
const returnTo = computed(() => {
  if (query.list) return { name: 'delivery-list', params: { id: query.list } };
  if (query.from === 'schedule') return { name: 'schedule', query: delivery.value ? { date: delivery.value.delivery_date } : {} };
  return { name: 'delivery', params: { id: props.id } };
});

async function load() {
  loadError.value = '';
  try {
    delivery.value = (await deliveryService.get(props.id)).data.data.delivery;
    riders.value = (await scheduleService.riders(delivery.value.delivery_date)).data.data.riders;
  } catch (error) {
    loadError.value = error.status === 404 ? 'This delivery request was not found.' : 'The form could not be loaded. Try again.';
  }
}

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await scheduleService.reassign(props.id, { ...form, version: delivery.value.version });
  flash.showOnNextPage(data.message);
  await router.push(returnTo.value);
});

load();
</script>
