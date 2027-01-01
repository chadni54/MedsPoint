<template>
  <RouterLink :to="{ name: 'medicine', params: { id } }" class="text-link text-sm">← {{ medicine?.name ?? 'Medicine' }}</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Edit medicine</h1>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!medicine" role="status" class="mt-6 text-slate-600">Loading medicine…</p>
  <template v-else>
    <p class="mt-1 text-sm text-slate-600">{{ medicine.product_code }} · {{ titleOf(medicine) }}</p>
    <MedicineForm :key="medicine.id" :medicine="medicine" />
  </template>
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useRecord } from '@/composables/useRecord';
import MedicineForm from '@/modules/medicines/components/MedicineForm.vue';
import { titleOf } from '@/modules/medicines/labels';
import { medicineService } from '@/modules/medicines/services/medicineService';

const props = defineProps({ id: { type: String, required: true } });
const { record: medicine, loadError, load } = useRecord(() => props.id, medicineService.get, 'medicine');
</script>
