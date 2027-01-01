<template>
  <RouterLink :to="{ name: 'inventory' }" class="text-link text-sm">← Inventory</RouterLink>
  <h1 class="mt-3 text-2xl font-semibold">Forecast settings</h1>
  <p class="mt-1 text-sm text-slate-600">Used for the forecast, the order list and the low stock alert.</p>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!settings" role="status" class="mt-6 text-slate-600">Loading settings…</p>
  <form v-else class="card mt-5" novalidate @submit.prevent="submit">
    <div class="grid items-start gap-5 p-6 md:grid-cols-2">
      <ErrorBox v-if="message" class="md:col-span-2">{{ message }}</ErrorBox>
      <FormSelect v-model="percent" label="Safety buffer *" :hint="hint" :error="errors.safety_buffer_percent?.[0]">
        <option v-for="choice in settings.safety_buffer_choices" :key="choice" :value="String(choice)">{{ choice }}%</option>
      </FormSelect>
      <FormInput :model-value="`${settings.low_stock_days} days`" label="Low stock alert looks ahead" disabled />
      <div class="text-sm md:col-span-2">
        <h2 class="font-semibold">When staff get an alert</h2>
        <p class="mt-1 text-slate-600">Current stock is less than the repeat demand of the next {{ settings.low_stock_days }} days plus the safety buffer.</p>
      </div>
    </div>
    <div class="flex justify-end gap-3 border-t border-slate-200 p-6">
      <RouterLink :to="{ name: 'inventory' }" class="btn-outline">Cancel</RouterLink>
      <button type="submit" class="btn-primary" :disabled="loading">{{ loading ? 'Saving…' : 'Save settings' }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import FormInput from '@/components/ui/FormInput.vue';
import FormSelect from '@/components/ui/FormSelect.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { inventoryService } from '@/modules/inventory/services/inventoryService';
import { useStockAlertsStore } from '@/modules/inventory/stores/stockAlerts';
import { useFlashStore } from '@/stores/flash';

const flash = useFlashStore();
const stockAlerts = useStockAlertsStore();
const settings = ref(null);
const loadError = ref('');
const percent = ref('');

const hint = computed(() => {
  const choices = settings.value.safety_buffer_choices;
  return `From ${choices[0]}% to ${choices.at(-1)}%, for new patients and urgent prescriptions.`;
});

function show(answer) {
  settings.value = answer.data.data.settings;
  percent.value = String(settings.value.safety_buffer_percent);
}

async function load() {
  loadError.value = '';
  try {
    show(await inventoryService.settings());
  } catch {
    loadError.value = 'The settings could not be loaded. Try again.';
  }
}

const { errors, message, loading, submit } = useFormSubmit(async () => {
  flash.clear();
  const answer = await inventoryService.saveSettings({ safety_buffer_percent: percent.value });
  show(answer);
  flash.show(answer.data.message, `The forecast and the alerts now use a safety buffer of ${percent.value}%.`);
  // Other medicines can be low now.
  stockAlerts.refresh();
});

onMounted(load);
</script>
