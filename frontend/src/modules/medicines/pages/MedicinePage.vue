<template>
  <RouterLink :to="{ name: 'medicines' }" class="text-link text-sm">← Medicines</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicine" role="status" class="mt-6 text-slate-600">Loading medicine…</p>
  <template v-else>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ medicine.name }} <StatusBadge :status="medicine.is_active ? 'active' : 'inactive'" /></h1>
        <p class="mt-1 text-sm text-slate-600">{{ medicine.product_code }} · {{ titleOf(medicine) }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <RouterLink v-if="authStore.can('inventory.view')" :to="{ name: 'inventory-medicine', params: { id } }" class="btn-outline">View stock</RouterLink>
        <RouterLink v-if="authStore.can('medicines.manage')" :to="{ name: 'medicine-edit', params: { id } }" class="btn-primary">Edit medicine</RouterLink>
      </div>
    </header>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section v-for="[title, rows] in cards" :key="title" class="card p-5">
        <h2 class="font-semibold">{{ title }}</h2>
        <dl class="mt-3 space-y-1.5">
          <div v-for="[name, value] in rows" :key="name" class="flex gap-2"><dt class="text-slate-600">{{ name }}:</dt><dd class="min-w-0 break-words">{{ value || 'not added' }}</dd></div>
        </dl>
        <p v-if="title === 'References' && medicine.added_by" class="mt-3 text-slate-600">Added by {{ medicine.added_by }} on {{ formatDayOf(medicine.created_at) }}</p>
      </section>
    </div>
  </template>
</template>

<script setup>
import { computed } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { DOSAGE_FORMS, hasUsualUnit, titleOf } from '@/modules/medicines/labels';
import { medicineService } from '@/modules/medicines/services/medicineService';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';
import { formatDayOf } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const { record: medicine, loadError, load } = useRecord(() => props.id, medicineService.get, 'medicine');

const cards = computed(() => {
  const { strength, dosage_form: form, pack_size: packSize, unit, is_active: isActive, product_code: code, rxweb_product_ref: rxweb, dmd_code: dmd } = medicine.value;
  return [
    [
      'Medicine',
      [
        ['Strength', strength],
        ['Dosage form', DOSAGE_FORMS[form]?.label],
        ['Pack size', packSize],
        // The dosage form says it, except when it can be counted in more than one way.
        ...(hasUsualUnit(medicine.value) ? [] : [['Counted in', unit]]),
        ['Product status', isActive ? 'Active' : 'Inactive'],
      ],
    ],
    [
      'References',
      [
        ['Product ID', code],
        ['RXWeb product reference', rxweb],
        ['dm+d code', dmd],
      ],
    ],
  ];
});
</script>
