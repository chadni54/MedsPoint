<template>
  <RouterLink :to="returnTo" class="text-link text-sm">← {{ item?.package.package_code ?? 'Return' }}</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Confirm return</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!item" role="status" class="mt-6 text-slate-600">Loading return…</p>
  <ErrorBox v-else-if="item.status !== 'waiting'" class="mt-5">This return is already confirmed by {{ item.confirmed_by }}.</ErrorBox>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">{{ summary }}</p>
    <form class="card mt-5" novalidate @submit.prevent="submit">
      <div class="grid items-start gap-5 p-6 md:grid-cols-2">
        <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
          <div>
            <p class="font-semibold">{{ message || 'The return is not confirmed' }}</p>
            <p v-if="!message" class="font-normal">{{ errors.is_checked ? 'Tick the box when you have the package.' : 'Check the marked field.' }}</p>
          </div>
          <RouterLink v-if="code" :to="returnTo" class="btn-outline">Open the return</RouterLink>
        </ErrorBox>
        <FormInput :model-value="item.package.package_code" label="Package ID" disabled />
        <FormInput :model-value="item.brought_back_at ? formatDateTime(item.brought_back_at) : 'Not recorded by the rider'" label="Returned on" disabled />
        <div class="md:col-span-2">
          <FormInput v-model="form.comment" label="Comment" autocomplete="off" maxlength="250" placeholder="Add a comment if needed" :error="errors.comment?.[0]" />
        </div>
        <div class="md:col-span-2">
          <label class="flex cursor-pointer items-start gap-2.5 rounded-md p-2 text-sm" :class="errors.is_checked && 'border-2 border-red-800'">
            <input v-model="form.is_checked" type="checkbox" :aria-invalid="Boolean(errors.is_checked)" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
            I have checked the package ID and the package is at the pharmacy
          </label>
          <FieldError :message="errors.is_checked?.[0]" />
        </div>
      </div>
      <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
        <RouterLink :to="returnTo" class="btn-outline">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Confirm return' }}</button>
      </div>
    </form>
  </template>
</template>

<script setup>
import { computed, reactive } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useRecord } from '@/composables/useRecord';
import { returnService } from '@/modules/returns/services/returnService';
import { useFlashStore } from '@/stores/flash';
import { formatDateTime } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const router = useRouter();
const flash = useFlashStore();
const { record: item, loadError, load } = useRecord(() => props.id, returnService.get, 'return');

// The box starts empty: staff tick it when they have the package in their hands.
const form = reactive({ is_checked: false, comment: '' });
const returnTo = computed(() => ({ name: 'return', params: { id: props.id } }));
const summary = computed(() => {
  const { package: pack, delivery, patient, rider, brought_back_at: time } = item.value;
  return [pack.package_code, delivery.request_code, patient.full_name, time ? `brought back by ${rider.full_name}` : `with ${rider.full_name}`].join(' · ');
});

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await returnService.confirm(props.id, form);
  flash.showOnNextPage(data.message, 'The return is saved in the delivery history.');
  await router.push(returnTo.value);
});
</script>
