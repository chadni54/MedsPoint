<template>
  <RouterLink :to="{ name: 'rider', params: { id } }" class="text-link text-sm">← {{ rider?.full_name ?? 'Rider' }}</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!rider" role="status" class="mt-6 text-slate-600">Loading rider…</p>
  <template v-else>
    <h1 class="mt-3 text-2xl font-semibold">Edit rider</h1>
    <p class="mt-1 text-sm text-slate-600">{{ rider.full_name }} · {{ rider.rider_code }}</p>
    <RiderForm :key="rider.id" :rider="rider" />
  </template>
</template>

<script setup>
import ErrorBox from '@/components/ui/ErrorBox.vue';
import RiderForm from '@/modules/riders/components/RiderForm.vue';
import { useRider } from '@/modules/riders/composables';

const props = defineProps({ id: { type: String, required: true } });
const { rider, loadError, load } = useRider(() => props.id);
</script>
