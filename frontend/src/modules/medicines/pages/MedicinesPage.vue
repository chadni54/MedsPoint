<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Medicines</h1>
      <p class="mt-1 text-sm text-slate-600">Staff choose from this list on a GP request and an order. The name and strength are sent to the GP as written here.</p>
    </div>
    <button type="button" class="btn-primary" @click="edit(null)">+ Add medicine</button>
  </header>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicines" role="status" class="mt-6 text-slate-600">Loading medicines…</p>
  <template v-else>
    <input
      v-model="search"
      type="search"
      autocomplete="off"
      placeholder="Search by name"
      aria-label="Search by name"
      class="mt-6 h-11 w-full max-w-md rounded-md border border-slate-500 bg-white px-3.5 text-sm placeholder:text-slate-500 focus:outline-2 focus:outline-brand-600"
    />
    <div class="card relative mt-4 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr><th scope="col">Medicine</th><th scope="col">Strength</th><th scope="col">Unit</th><th scope="col">Pack size</th><th scope="col">In stock</th><th scope="col">Status</th><th scope="col">Action</th></tr>
        </thead>
        <tbody>
          <tr v-for="medicine in shown" :key="medicine.id">
            <td class="font-medium">{{ medicine.name }}</td>
            <td>{{ medicine.strength || '—' }}</td>
            <td>{{ medicine.unit }}</td>
            <td>{{ medicine.pack_size ?? '—' }}</td>
            <td>
              <RouterLink v-if="authStore.can('inventory.view')" :to="{ name: 'inventory-medicine', params: { id: medicine.id } }" class="text-link">
                {{ medicine.stock_quantity }}<span class="sr-only"> {{ medicine.unit }} of {{ medicine.name }} {{ medicine.strength }}, open in Inventory</span>
              </RouterLink>
              <template v-else>{{ medicine.stock_quantity }}</template>
            </td>
            <td><StatusBadge :status="medicine.is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap">
              <button type="button" class="btn-outline" :aria-label="`Edit ${medicine.name} ${medicine.strength}`" @click="edit(medicine)">Edit</button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="shown.length === 0" class="border-t border-slate-200 p-10 text-center font-semibold">
        {{ medicines.length ? 'No medicine found' : 'No medicines yet' }}
      </p>
    </div>
  </template>

  <MedicineDialog v-if="isOpen" :medicine="editing" @saved="load" @close="isOpen = false" />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import MedicineDialog from '@/modules/medicines/components/MedicineDialog.vue';
import { medicineService } from '@/modules/medicines/services/medicineService';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';

const authStore = useAuthStore();
const medicines = ref(null);
const loadError = ref('');
const search = ref('');
const editing = ref(null);
const isOpen = ref(false);

const shown = computed(() => {
  const text = search.value.trim().toLowerCase();
  return medicines.value.filter(({ name }) => name.toLowerCase().includes(text));
});

function edit(medicine) {
  editing.value = medicine;
  isOpen.value = true;
}

async function load() {
  loadError.value = '';
  try {
    medicines.value = (await medicineService.all()).data.data.medicines;
  } catch {
    loadError.value = 'Medicines could not be loaded.';
  }
}

onMounted(load);
</script>
