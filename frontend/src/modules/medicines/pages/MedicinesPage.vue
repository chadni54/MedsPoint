<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Medicines</h1>
      <p class="mt-1 text-sm text-slate-600">Medicines and products that staff use in orders. All details are entered by hand.</p>
    </div>
    <RouterLink v-if="canManage" :to="{ name: 'medicine-new' }" class="btn-primary">+ Add medicine</RouterLink>
  </header>

  <div role="search" class="mt-6 flex flex-wrap gap-3">
    <input
      v-model="filters.search"
      type="search"
      maxlength="120"
      autocomplete="off"
      placeholder="Search by medicine, product ID or dm+d code"
      aria-label="Search by medicine, product ID or dm+d code"
      class="h-11 min-w-72 flex-1 rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <select v-model="filters.form" aria-label="Dosage form" :class="FILTER">
      <option value="">Dosage form: All</option>
      <option v-for="(form, value) in DOSAGE_FORMS" :key="value" :value="value">{{ form.label }}</option>
    </select>
    <select v-model="filters.status" aria-label="Status" :class="FILTER">
      <option value="">Status: All</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
  </div>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicines" role="status" class="mt-6 text-slate-600">Loading medicines…</p>
  <div v-else-if="shown.length === 0" role="status" class="card mt-4 px-6 py-12 text-center">
    <template v-if="medicines.length">
      <p class="font-semibold">No medicines found</p>
      <p class="mt-1 text-sm text-slate-600">{{ canManage ? 'Check the spelling, or add the medicine.' : 'Check the spelling, or clear the filters.' }}</p>
      <button type="button" class="btn-outline mt-5" @click="Object.assign(filters, NO_FILTERS)">Clear filters</button>
    </template>
    <p v-else class="font-semibold">No medicines yet</p>
  </div>
  <template v-else>
    <div class="card relative mt-4 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="medicine in shown" :key="medicine.id">
            <td class="whitespace-nowrap">{{ medicine.product_code }}</td>
            <td class="font-medium">{{ medicine.name }}</td>
            <td>{{ medicine.product_name || '—' }}</td>
            <td>{{ medicine.strength || '—' }}</td>
            <td>{{ DOSAGE_FORMS[medicine.dosage_form]?.label ?? '—' }}</td>
            <td>{{ medicine.pack_size ?? '—' }}</td>
            <td><StatusBadge :status="medicine.is_active ? 'active' : 'inactive'" /></td>
            <td>
              <RouterLink :to="{ name: 'medicine', params: { id: medicine.id } }" class="btn-outline">View<span class="sr-only"> {{ titleOf(medicine) }}, {{ medicine.product_code }}</span></RouterLink>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p role="status" class="mt-3 text-sm text-slate-600">{{ shown.length }} of {{ medicines.length }}</p>
  </template>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { DOSAGE_FORMS, titleOf } from '@/modules/medicines/labels';
import { medicineService } from '@/modules/medicines/services/medicineService';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';

const COLUMNS = ['Product ID', 'Medicine name', 'Product name', 'Strength', 'Dosage form', 'Pack size', 'Status', 'Action'];
const FILTER = 'h-11 cursor-pointer rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600';
const NO_FILTERS = { search: '', form: '', status: '' };

const canManage = computed(() => useAuthStore().can('medicines.manage'));
const medicines = ref(null);
const loadError = ref('');
const filters = reactive({ ...NO_FILTERS });

// The whole list is loaded, because the order form needs it like that too.
const shown = computed(() => {
  const text = filters.search.trim().toLowerCase();
  return medicines.value.filter(
    (medicine) =>
      (!filters.status || medicine.is_active === (filters.status === 'active')) &&
      (!filters.form || medicine.dosage_form === filters.form) &&
      [`${medicine.name} ${medicine.strength}`, medicine.product_name, medicine.product_code, medicine.dmd_code, medicine.rxweb_product_ref].some((value) => value?.toLowerCase().includes(text)),
  );
});

async function load() {
  loadError.value = '';
  try {
    medicines.value = (await medicineService.all()).data.data.medicines;
  } catch {
    loadError.value = 'Medicines could not be loaded. Try again.';
  }
}

onMounted(load);
</script>
