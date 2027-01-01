<template>
  <form class="card mt-5" novalidate @submit.prevent="submit">
    <div class="p-6">
      <ErrorBox v-if="message" class="mb-5">
        {{ message }}
        <RouterLink v-if="code" :to="{ name: 'delivery', params: { id: delivery.id } }" class="btn-outline">Open the request</RouterLink>
      </ErrorBox>
      <p class="mb-5 rounded-lg border border-slate-500 bg-slate-50 px-4 py-3 text-sm">
        <span class="font-semibold">{{ riderOf(delivery) }} has this delivery.</span> With a new date, it has no rider, time slot or delivery list any more, and you must assign a rider again.
      </p>
      <div class="max-w-sm">
        <FormInput v-model="date" label="Delivery date *" type="date" :min="dates.first" :max="dates.last" :error="errors.delivery_date?.[0]" />
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Change date' }}</button>
    </div>
  </form>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { riderOf } from '@/modules/deliveries/labels';
import { scheduleService } from '@/modules/schedule/services/scheduleService';
import { useFlashStore } from '@/stores/flash';

/** For a delivery with a rider. Without one, staff edit the whole request. */
const props = defineProps({
  delivery: { type: Object, required: true },
  dates: { type: Object, required: true },
});

const router = useRouter();
const flash = useFlashStore();
const date = ref(props.delivery.delivery_date);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await scheduleService.changeDate(props.delivery.id, { version: props.delivery.version, delivery_date: date.value });
  flash.showOnNextPage(data.message);
  await router.push({ name: 'delivery', params: { id: props.delivery.id } });
});
</script>
