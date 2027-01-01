<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
        <div>
          <p class="font-semibold">{{ message || 'The rider is not saved' }}</p>
          <p v-if="!message" class="font-normal">Correct the marked details, then save again.</p>
        </div>
        <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>
      <FormInput v-model="form.full_name" label="Rider name *" autocomplete="off" maxlength="120" :error="errors.full_name?.[0]" />
      <FormInput v-model="form.phone" label="Contact number *" type="tel" autocomplete="off" maxlength="20" placeholder="07700 900123" :error="errors.phone?.[0]" />
      <div role="radiogroup" :aria-labelledby="typeId">
        <p :id="typeId" class="text-sm font-semibold text-slate-800">Rider type *</p>
        <div class="mt-2 flex flex-wrap gap-x-10 gap-y-3">
          <label v-for="(label, type) in RIDER_TYPES" :key="type" class="flex cursor-pointer items-start gap-2.5 text-sm">
            <input v-model="form.rider_type" type="radio" name="rider_type" :value="type" :aria-invalid="Boolean(errors.rider_type)" class="mt-0.5 h-4.5 w-4.5 accent-brand-600" />
            <span>{{ label }}<span class="block text-slate-600">{{ RIDER_TYPE_HINTS[type] }}</span></span>
          </label>
        </div>
        <FieldError :message="errors.rider_type?.[0]" />
      </div>
      <FormSelect v-model="form.status" label="Status *" :error="errors.status?.[0]">
        <option v-for="(label, status) in RIDER_STATUSES" :key="status" :value="status">{{ label }}</option>
      </FormSelect>
      <p class="text-sm text-slate-600 md:col-span-2">
        <template v-if="rider">Rider ID {{ rider.rider_code }} cannot be changed.</template>
        <template v-else>Medspoint creates the rider ID and a temporary PIN when you save. The rider uses them to log in to the rider app.</template>
      </p>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="rider ? { name: 'rider', params: { id: rider.id } } : { name: 'riders' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : rider ? 'Save changes' : 'Save rider' }}</button>
    </div>
  </form>
</template>

<script setup>
import { nextTick, reactive, ref, useId } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { RIDER_STATUSES, RIDER_TYPES, RIDER_TYPE_HINTS } from '@/modules/riders/labels';
import { riderService } from '@/modules/riders/services/riderService';
import { useTemporaryPinStore } from '@/modules/riders/stores/temporaryPin';
import { useFlashStore } from '@/stores/flash';
import { formatMobile } from '@/utils/format';

// Without a rider, the form adds a new one.
const props = defineProps({ rider: { type: Object, default: null } });

const router = useRouter();
const flash = useFlashStore();
const temporaryPin = useTemporaryPinStore();
const formElement = ref(null);
const typeId = useId();

const form = reactive({
  full_name: props.rider?.full_name ?? '',
  phone: props.rider ? formatMobile(props.rider.phone) : '',
  rider_type: props.rider?.rider_type ?? '',
  status: props.rider?.status ?? 'active',
});
const { allowLeaving } = useUnsavedChanges(form);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { data } = await (props.rider ? riderService.update(props.rider.id, { ...form, version: props.rider.version }) : riderService.create(form));
  const { rider, temporary_pin: pin } = data.data;

  allowLeaving();
  temporaryPin.keep(rider.id, pin, !props.rider);
  flash.showOnNextPage(data.message, pin && !props.rider ? 'Give the rider the rider ID and the temporary PIN. The PIN is shown only once.' : '');
  await router.push({ name: 'rider', params: { id: rider.id } });
});

async function save() {
  await submit();
  await nextTick();
  const invalidField = formElement.value?.querySelector('[aria-invalid="true"]');
  if (invalidField) invalidField.focus();
  else if (message.value) formElement.value?.scrollIntoView();
}

function reloadPage() {
  allowLeaving();
  window.location.reload();
}
</script>
