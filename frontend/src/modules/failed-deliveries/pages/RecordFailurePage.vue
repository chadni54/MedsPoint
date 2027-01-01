<template>
  <RouterLink :to="{ name: 'failed-deliveries' }" class="text-link text-sm">← Failed deliveries</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Record failed delivery</h1>
  <p class="mt-1 text-sm text-slate-600">For a delivery that is out with a rider, when the rider cannot record it in the app.</p>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!deliveries" role="status" class="mt-6 text-slate-600">Loading…</p>
  <p v-else-if="!deliveries.length" class="card mt-5 px-6 py-12 text-center font-semibold">No delivery is out with a rider now.</p>
  <form v-else ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-4">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-4">
        <div>
          <p class="font-semibold">{{ message || 'The failed delivery is not saved' }}</p>
          <p v-if="!message" class="font-normal">Complete the marked fields.</p>
        </div>
        <button v-if="code" type="button" class="btn-outline" @click="reload">Reload</button>
      </ErrorBox>
      <div class="md:col-span-2">
        <FormSelect v-model="form.delivery_id" label="Delivery request *" :error="errors.delivery_id?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="delivery in deliveries" :key="delivery.id" :value="delivery.id">{{ delivery.request_code }} · {{ delivery.patient.full_name }}</option>
        </FormSelect>
      </div>
      <div class="md:col-span-2">
        <FormInput
          :model-value="chosen?.rider?.full_name ?? ''"
          label="Rider"
          disabled
          :hint="chosen ? `Out for delivery since ${formatDateTime(chosen.picked_up_at)}` : ''"
        />
      </div>
      <div class="md:col-span-2">
        <FormSelect v-model="form.reason" label="Failure reason *" :error="errors.reason?.[0]">
          <option value="" disabled>Choose</option>
          <option v-for="(label, value) in REASONS" :key="value" :value="value">{{ label }}</option>
        </FormSelect>
      </div>
      <FormInput v-model="form.attempt_date" label="Attempt date *" type="date" :max="ukToday()" :error="errors.attempt_date?.[0]" />
      <FormInput v-model="form.attempt_time" label="Attempt time *" type="time" :error="errors.attempt_time?.[0]" />
      <div class="md:col-span-4">
        <FormInput
          v-model="form.comment"
          :label="form.reason === 'other' ? 'Rider comments *' : 'Rider comments'"
          autocomplete="off"
          maxlength="250"
          placeholder="What did the rider say?"
          :error="errors.comment?.[0]"
        />
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="{ name: 'failed-deliveries' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save failed delivery' }}</button>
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
import { REASONS } from '@/modules/failed-deliveries/labels';
import { failedDeliveryService } from '@/modules/failed-deliveries/services/failedDeliveryService';
import { useFlashStore } from '@/stores/flash';
import { formatDateTime, ukToday } from '@/utils/format';

const router = useRouter();
const flash = useFlashStore();

const deliveries = ref(null);
const loadError = ref('');
const formElement = ref(null);
const form = reactive({ delivery_id: '', reason: '', attempt_date: '', attempt_time: '', comment: '' });
const chosen = computed(() => deliveries.value.find(({ id }) => id === form.delivery_id));

async function load() {
  loadError.value = '';
  try {
    deliveries.value = await failedDeliveryService.choices();
    // A colleague or the rider may have recorded it in the meantime.
    if (!chosen.value) form.delivery_id = '';
  } catch {
    loadError.value = 'The form could not be loaded. Try again.';
  }
}

const { errors, message, code, loading, submit, clear } = useFormSubmit(async () => {
  const { data } = await failedDeliveryService.record({ ...form, version: chosen.value?.version });
  flash.showOnNextPage(data.message, 'Reschedule it or return the package.');
  await router.push({ name: 'failed-delivery', params: { id: data.data.failure.id } });
});

function reload() {
  clear();
  load();
}

async function save() {
  await submit();
  await nextTick();
  if (message.value || Object.keys(errors.value).length) formElement.value?.scrollIntoView();
}

load();
</script>
