<template>
  <RouterLink :to="{ name: 'gp-surgeries' }" class="text-link text-sm">← Settings</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!surgery && !loadError" role="status" class="mt-6 text-slate-600">Loading GP surgery…</p>
  <template v-if="surgery">
    <h1 class="mt-3 text-2xl font-semibold">Edit GP surgery</h1>
    <p class="mt-1 text-sm text-slate-600">{{ surgery.name }}</p>
    <GpSurgeryForm :key="surgery.id" :surgery="surgery" />

    <section class="card mt-5 p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold">GPs of this surgery</h2>
        <button type="button" class="btn-outline" @click="editing = { gp: null }">+ Add GP</button>
      </div>
      <ul v-if="surgery.gps.length" class="mt-3 divide-y divide-slate-200">
        <li v-for="gp in surgery.gps" :key="gp.id" class="flex items-center justify-between gap-3 py-2 text-sm">
          <span>{{ gp.full_name }}<span v-if="!gp.is_active" class="text-slate-600"> (inactive)</span></span>
          <button type="button" class="btn-outline" @click="editing = { gp }">Edit<span class="sr-only"> {{ gp.full_name }}</span></button>
        </li>
      </ul>
      <p v-else class="mt-3 text-sm text-slate-600">No GP yet.</p>
    </section>
    <GpDialog v-if="editing" :surgery="surgery" :gp="editing.gp" @saved="reloadGps" @close="editing = null" />
  </template>
</template>

<script setup>
import { ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import GpDialog from '@/modules/settings/components/GpDialog.vue';
import GpSurgeryForm from '@/modules/settings/components/GpSurgeryForm.vue';

const props = defineProps({ id: { type: String, required: true } });
const editing = ref(null);

async function find(id) {
  const found = (await gpSurgeryService.all()).data.data.gp_surgeries.find((surgery) => surgery.id === id);
  if (!found) throw { status: 404 };
  return found;
}

const { record: surgery, loadError, load } = useRecord(() => props.id, find, 'GP surgery');

/** Only the GPs: the form keeps its version, so that a change by somebody else is still noticed. */
async function reloadGps() {
  surgery.value = { ...surgery.value, gps: (await find(props.id)).gps };
}
</script>
