<template>
  <SettingsHeader open="gp-surgeries" :total="surgeries?.length ?? null">
    <RouterLink :to="{ name: 'gp-surgery-add' }" class="btn-primary">+ Add GP surgery</RouterLink>
  </SettingsHeader>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!surgeries" role="status" class="mt-6 text-slate-600">Loading GP surgeries…</p>
  <template v-else>
    <p class="mt-4 text-sm text-slate-600">Staff choose from this list for patients. GP requests go to the email address of the surgery.</p>
    <div class="card mt-4 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="surgery in surgeries" :key="surgery.id">
            <td class="font-medium">{{ surgery.name }}</td>
            <td>
              <ul v-if="surgery.gps.length">
                <li v-for="gp in surgery.gps" :key="gp.id">{{ gp.full_name }}<span v-if="!gp.is_active" class="text-slate-600"> (inactive)</span></li>
              </ul>
              <span v-else class="text-slate-600">No GP</span>
            </td>
            <td>{{ surgery.email }}</td>
            <td><StatusBadge :status="surgery.is_active ? 'active' : 'inactive'" /></td>
            <td><RouterLink :to="{ name: 'gp-surgery-edit', params: { id: surgery.id } }" class="btn-outline">Edit<span class="sr-only"> {{ surgery.name }}</span></RouterLink></td>
          </tr>
        </tbody>
      </table>
      <p v-if="surgeries.length === 0" class="border-t border-slate-200 p-10 text-center font-semibold">No GP surgeries yet</p>
    </div>
  </template>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';
import { gpSurgeryService } from '@/modules/patients/services/patientService';
import SettingsHeader from '@/modules/settings/components/SettingsHeader.vue';

const COLUMNS = ['Surgery name', 'GP name', 'GP email address', 'Status', 'Action'];
const surgeries = ref(null);
const loadError = ref('');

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
