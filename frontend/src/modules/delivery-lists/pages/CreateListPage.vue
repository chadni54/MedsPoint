<template>
  <RouterLink :to="{ name: 'delivery-lists' }" class="text-link text-sm">← Delivery lists</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Create delivery list</h1>
  <p class="mt-1 text-sm text-slate-600">Only delivery requests with a ready package and no rider are shown.</p>

  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message || errors.delivery_ids" class="md:col-span-2">
        <div>
          <p class="font-semibold">{{ message || (sentCount ? 'The list is not saved' : 'No delivery request is chosen') }}</p>
          <p v-if="errors.delivery_ids" class="font-normal">{{ errors.delivery_ids[0] }}</p>
        </div>
      </ErrorBox>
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
      <FormInput v-if="isSameDay" key="today" :model-value="today" label="Delivery date *" type="date" disabled />
      <FormInput v-else key="date" v-model="form.delivery_date" label="Delivery date *" type="date" :min="today" :error="errors.delivery_date?.[0]" />
      <div class="min-w-0 md:col-span-2">
        <p class="mb-2 text-sm font-semibold text-slate-800">Delivery requests *</p>
        <DeliveryChoices ref="choices" v-model="chosen" :type="form.delivery_type" :date="isSameDay ? today : form.delivery_date" />
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="{ name: 'delivery-lists' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save list' }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, nextTick, reactive, ref, useId } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { TYPES, TYPE_HINTS } from '@/modules/deliveries/labels';
import DeliveryChoices from '@/modules/delivery-lists/components/DeliveryChoices.vue';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { useFlashStore } from '@/stores/flash';
import { ukToday } from '@/utils/format';

const router = useRouter();
const flash = useFlashStore();
const typeId = useId();
const today = ukToday();

const form = reactive({ delivery_type: 'normal', delivery_date: '' });
const chosen = ref([]);
// The choice is empty again after an error.
const sentCount = ref(0);
const choices = ref(null);
const formElement = ref(null);
const isSameDay = computed(() => form.delivery_type === 'same_day');

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { data } = await deliveryListService.create({ ...form, delivery_ids: chosen.value });
  flash.showOnNextPage(data.message, 'Next: assign a rider.');
  await router.push({ name: 'delivery-list', params: { id: data.data.list.id } });
});

async function save() {
  sentCount.value = chosen.value.length;
  await submit();
  // One of them is not free any more, so show the present ones.
  if (errors.value.delivery_ids && sentCount.value) choices.value?.load();
  await nextTick();
  if (message.value || Object.keys(errors.value).length) formElement.value?.scrollIntoView();
}
</script>
