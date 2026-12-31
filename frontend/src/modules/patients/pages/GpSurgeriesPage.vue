<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">GP surgeries</h1>
      <p class="mt-1 text-sm text-slate-600">Staff choose from this list on the patient form. GP requests go to the surgery's NHSmail address.</p>
    </div>
    <button type="button" class="btn-primary" @click="edit({ kind: 'surgery' })">+ Add surgery</button>
  </header>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!surgeries" role="status" class="mt-6 text-slate-600">Loading GP surgeries…</p>
  <div v-else class="card mt-6 overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr><th scope="col">Surgery</th><th scope="col">NHSmail</th><th scope="col">GPs</th><th scope="col">Status</th><th scope="col">Action</th></tr>
      </thead>
      <tbody>
        <tr v-for="surgery in surgeries" :key="surgery.id">
          <td class="font-medium">{{ surgery.name }}</td>
          <td>{{ surgery.email }}</td>
          <td>
            <ul>
              <li v-for="gp in surgery.gps" :key="gp.id">
                {{ gp.full_name }}<span v-if="!gp.is_active" class="text-slate-600"> (inactive)</span>
                <button type="button" class="text-link ml-2 cursor-pointer" :aria-label="`Edit ${gp.full_name}`" @click="edit({ kind: 'gp', item: gp })">
                  Edit
                </button>
              </li>
            </ul>
            <button type="button" class="text-link cursor-pointer" :aria-label="`Add a GP to ${surgery.name}`" @click="edit({ kind: 'gp', surgery })">
              + Add GP
            </button>
          </td>
          <td><StatusBadge :status="surgery.is_active ? 'active' : 'inactive'" /></td>
          <td><button type="button" class="btn-outline" :aria-label="`Edit ${surgery.name}`" @click="edit({ kind: 'surgery', item: surgery })">Edit</button></td>
        </tr>
      </tbody>
    </table>
    <p v-if="surgeries.length === 0" class="border-t border-slate-200 p-10 text-center font-semibold">No GP surgeries yet</p>
  </div>

  <GpSurgeryDialog v-if="editing" v-bind="editing" @saved="load" @close="editing = null" />
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import GpSurgeryDialog from '@/modules/patients/components/GpSurgeryDialog.vue';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';
import { gpSurgeryService } from '@/modules/patients/services/patientService';

const surgeries = ref(null);
const loadError = ref('');
const editing = ref(null);

function edit(target) {
  editing.value = target;
}

async function load() {
  loadError.value = '';
  try {
    surgeries.value = (await gpSurgeryService.all()).data.data.gp_surgeries;
  } catch {
    loadError.value = 'GP surgeries could not be loaded.';
  }
}

onMounted(load);
</script>
