<template>
  <fieldset class="min-w-0">
    <legend class="text-sm font-semibold text-slate-800">Rider *</legend>
    <div v-if="!riders.length" class="mt-2 text-sm">No active riders. Add a rider first.</div>
    <div v-else class="card relative mt-2 overflow-x-auto" :class="error && 'border-2 border-red-800'">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Choose</th><th scope="col">Rider name</th><th scope="col">Rider type</th>
            <th scope="col">Available now<span class="block text-xs font-normal">Set by the rider</span></th>
            <th scope="col">Deliveries on {{ formatDate(date) }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="rider in riders" :key="rider.id" :class="!canGetDeliveries(rider) && 'bg-slate-100 text-slate-500'">
            <td>
              <input
                v-model="chosen"
                type="radio"
                name="rider_id"
                :value="rider.id"
                :disabled="!canGetDeliveries(rider)"
                :aria-label="rider.full_name"
                class="h-4.5 w-4.5 cursor-pointer accent-brand-600 disabled:cursor-default"
              />
            </td>
            <td>
              {{ rider.full_name }}<span class="block text-slate-600">{{ rider.rider_code }}</span>
              <span v-if="rider.is_pin_locked" class="block font-medium text-red-800">PIN locked</span>
              <span v-if="cancelledBy.includes(rider.full_name)" class="block text-slate-600">Cancelled this delivery</span>
            </td>
            <td>{{ RIDER_TYPES[rider.rider_type] }}</td>
            <td>{{ availabilityOf(rider) }}</td>
            <td class="whitespace-nowrap">{{ dayText(rider.deliveries) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <FieldError :message="error" />
  </fieldset>
</template>

<script setup>
import FieldError from '@/components/ui/FieldError.vue';
import { RIDER_TYPES } from '@/modules/riders/labels';
import { availabilityOf, canGetDeliveries, dayText } from '@/modules/schedule/labels';
import { formatDate } from '@/utils/format';

/** Choose one rider. Those who cannot get deliveries are grey. */
defineProps({
  riders: { type: Array, required: true },
  // The day of the numbers in the last column.
  date: { type: String, required: true },
  error: { type: String, default: '' },
  // Names of riders who cancelled one of the deliveries.
  cancelledBy: { type: Array, default: () => [] },
});
const chosen = defineModel({ type: String, default: '' });
</script>
