<template>
  <div>
    <template v-if="patient">
      <p :id="labelId" class="text-sm font-semibold text-slate-800">Patient *</p>
      <div class="mt-1.5 flex min-h-12 items-center justify-between gap-3 rounded-md border px-3.5" :class="error ? 'border-2 border-red-800' : 'border-slate-500'" role="group" :aria-labelledby="labelId">
        <span class="min-w-0 break-words">{{ patient.full_name }} · {{ patient.patient_code }}</span>
        <button type="button" class="text-link cursor-pointer text-sm" @click="change">Change<span class="sr-only"> patient</span></button>
      </div>
      <FieldError :message="error" />
    </template>
    <template v-else>
      <FormInput ref="input" v-model="search" label="Patient *" type="search" autocomplete="off" maxlength="120" placeholder="Type the name or phone number" :error="error" />
      <div aria-live="polite" class="text-sm">
        <p v-if="loadError" class="mt-1.5 font-medium text-red-800">{{ loadError }}</p>
        <template v-else-if="found">
          <ul v-if="found.length" class="card mt-1.5 max-h-64 divide-y divide-slate-200 overflow-y-auto">
            <li v-for="option in found" :key="option.id">
              <button
                type="button"
                class="block w-full px-3.5 py-2 text-left enabled:cursor-pointer enabled:hover:bg-slate-100 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600 disabled:text-slate-500"
                :disabled="option.status !== 'active'"
                @click="patient = option"
              >
                {{ option.full_name }} · {{ option.patient_code }}<template v-if="option.status !== 'active'"> (inactive)</template>
                <!-- Two patients can have the same name. -->
                <span class="block text-slate-600">NHS {{ formatNhsNumber(option.nhs_number) }}</span>
              </button>
            </li>
          </ul>
          <p v-else class="mt-1.5 text-slate-600">No patient found.</p>
        </template>
        <RouterLink v-if="authStore.can('patients.edit')" :to="{ name: 'patient-add' }" class="text-link mt-2 inline-block">+ Add new patient</RouterLink>
      </div>
    </template>
  </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import FieldError from '@/components/ui/FieldError.vue';
import FormInput from '@/components/ui/FormInput.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { patientService } from '@/modules/patients/services/patientService';
import { formatNhsNumber } from '@/utils/format';

const TYPING_PAUSE = 300;
const SHORTEST_SEARCH = 2;

defineProps({ error: { type: String, default: '' } });
// A patient of the search or of the record, or null.
const patient = defineModel({ type: Object, default: null });

const authStore = useAuthStore();
const labelId = useId();
const input = ref(null);
const search = ref('');
const found = ref(null);
const loadError = ref('');

let latestRequest = 0;
let typingTimer = null;

async function load() {
  const request = ++latestRequest;
  const text = search.value.trim();
  loadError.value = '';

  if (text.length < SHORTEST_SEARCH) {
    found.value = null;
    return;
  }

  try {
    const { data } = await patientService.search({ search: text });
    // An older, slower answer must not replace a newer one.
    if (request === latestRequest) found.value = data.data.patients;
  } catch {
    if (request === latestRequest) loadError.value = 'Patients could not be loaded. Type again to retry.';
  }
}

async function change() {
  patient.value = null;
  search.value = '';
  await nextTick();
  input.value?.$el.querySelector('input').focus();
}

watch(search, () => {
  clearTimeout(typingTimer);
  typingTimer = setTimeout(load, TYPING_PAUSE);
});
onBeforeUnmount(() => clearTimeout(typingTimer));
</script>
