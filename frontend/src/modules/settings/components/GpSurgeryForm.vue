<template>
  <form ref="formElement" class="card mt-5" novalidate @submit.prevent="save">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message || Object.keys(errors).length" class="md:col-span-2">
        <div>
          <p class="font-semibold">{{ message || 'The GP surgery is not saved' }}</p>
          <p v-if="!message" class="font-normal">Complete the marked fields.</p>
        </div>
        <button v-if="code === 'VERSION_CONFLICT'" type="button" class="btn-outline" @click="reloadPage">Reload</button>
      </ErrorBox>
      <FormInput v-model="form.name" label="Surgery name *" maxlength="150" autocomplete="off" placeholder="Name of the surgery" :error="errors.name?.[0]" />
      <FormInput v-if="!surgery" v-model="form.gp_name" label="GP name *" maxlength="120" autocomplete="off" placeholder="For example Dr. Helen Moss" :error="errors.gp_name?.[0]" />
      <FormInput
        v-model="form.email"
        label="GP email address *"
        type="email"
        maxlength="254"
        autocomplete="off"
        hint="GP requests go here. It must end with @nhs.net."
        :error="errors.email?.[0]"
      />
      <FormSelect v-model="form.status" label="Status" :error="errors.is_active?.[0]">
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </FormSelect>
      <p v-if="form.status === 'inactive'" class="text-sm text-slate-600 md:col-span-2">Staff cannot choose an inactive surgery. Patients who have it keep it.</p>
      <p v-if="surgery && form.email.trim().toLowerCase() !== surgery.email" class="text-sm font-medium md:col-span-2">
        New GP requests, with the patient's details, go to the new address. Check it with the surgery.
      </p>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="{ name: 'gp-surgeries' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save GP surgery' }}</button>
    </div>
  </form>
</template>

<script setup>
import { nextTick, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { useUnsavedChanges } from '@/composables/useUnsavedChanges';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import { useFlashStore } from '@/stores/flash';

// Without a surgery, the form adds a new one with its first GP.
const props = defineProps({ surgery: { type: Object, default: null } });

const router = useRouter();
const flash = useFlashStore();
const formElement = ref(null);
const form = reactive({
  name: props.surgery?.name ?? '',
  email: props.surgery?.email ?? '',
  status: props.surgery?.is_active === false ? 'inactive' : 'active',
  ...(!props.surgery && { gp_name: '' }),
});
const { allowLeaving } = useUnsavedChanges(form);

const { errors, message, code, loading, submit } = useFormSubmit(async () => {
  const { status, ...fields } = form;
  const payload = { ...fields, is_active: status === 'active' };
  const { data } = await (props.surgery
    ? gpSurgeryService.update(props.surgery.id, { ...payload, version: props.surgery.version })
    : gpSurgeryService.add(payload));
  const saved = data.data.gp_surgery;

  allowLeaving();
  flash.showOnNextPage(`${saved.name} is saved`, saved.is_active ? 'Staff can choose it for patients and GP requests.' : 'Staff cannot choose it any more.');
  await router.push({ name: 'gp-surgeries' });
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
