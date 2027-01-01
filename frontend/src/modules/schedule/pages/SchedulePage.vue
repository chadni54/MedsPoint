<template>
  <header class="flex flex-wrap items-start justify-between gap-4">
    <div>
      <h1 class="text-2xl font-semibold">Schedule</h1>
      <p class="mt-1 text-sm text-slate-600">See who is available and every delivery for one day.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" class="btn-outline" @click="openDay(null)">Today</button>
      <button type="button" class="btn-outline" aria-label="Previous day" :disabled="!date" @click="openDay(addDays(date, -1))">‹</button>
      <input
        type="date"
        aria-label="Date"
        :value="date"
        class="h-10 rounded-md border border-slate-500 bg-white px-3 text-sm focus:outline-2 focus:outline-brand-600"
        @change="$event.target.value && openDay($event.target.value)"
      />
      <button type="button" class="btn-outline" aria-label="Next day" :disabled="!date" @click="openDay(addDays(date, 1))">›</button>
    </div>
  </header>

  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!day && !loadError" role="status" class="mt-6 text-slate-600">Loading schedule…</p>

  <div v-if="day" :aria-busy="loading" :class="loading && 'opacity-60'">
    <section v-for="delivery in cancelled.slice(0, MAX_BOXES)" :key="delivery.id" class="card mt-5 flex flex-wrap items-center justify-between gap-4 border-2 border-red-800 px-4 py-3 text-sm">
      <div class="min-w-0">
        <p class="font-semibold text-red-800">{{ delivery.rider_cancelled.rider }} cancelled {{ delivery.request_code }} before pickup</p>
        <p class="break-words">
          Reason: {{ delivery.rider_cancelled.reason }} · Cancelled on {{ formatDateTime(delivery.rider_cancelled.cancelled_at).replace(' ', ' at ') }} · Delivery date {{ formatDate(delivery.delivery_date) }} · Assign another available rider.
        </p>
      </div>
      <RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="btn-outline">View<span class="sr-only"> {{ delivery.request_code }}</span></RouterLink>
    </section>
    <p v-if="cancelled.length > MAX_BOXES" class="mt-3 text-sm font-medium text-red-800">{{ deliveriesText(cancelled.length - MAX_BOXES) }} more cancelled by riders</p>

    <h2 class="mt-6 font-semibold">Riders</h2>
    <div v-if="!day.riders.length" class="card mt-3 px-6 py-8 text-center text-sm">
      <p class="font-semibold">No active riders</p>
      <p class="mt-1 text-slate-600">Add a rider first.</p>
    </div>
    <div v-else class="card relative mt-3 overflow-x-auto">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col">Rider ID</th><th scope="col">Rider name</th><th scope="col">Rider type</th>
            <th scope="col">Available now<span class="block text-xs font-normal">Set by the rider</span></th>
            <th scope="col">Deliveries assigned</th><th v-if="authStore.can('riders.manage')" scope="col">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="rider in day.riders" :key="rider.id">
            <td class="whitespace-nowrap">{{ rider.rider_code }}</td>
            <td>{{ rider.full_name }}</td>
            <td>{{ RIDER_TYPES[rider.rider_type] }}</td>
            <td><GreyBadge>{{ availabilityOf(rider) }}</GreyBadge></td>
            <td class="whitespace-nowrap">{{ dayText(rider.deliveries) }}</td>
            <td v-if="authStore.can('riders.manage')">
              <RouterLink :to="{ name: 'rider', params: { id: rider.id } }" class="btn-outline">View<span class="sr-only"> {{ rider.full_name }}</span></RouterLink>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="mt-6 flex flex-wrap items-baseline justify-between gap-2">
      <h2 class="font-semibold">Deliveries</h2>
      <p v-if="canAssign && !selection.chosen.value.length && selection.selectable.value.length" class="text-sm text-slate-600">Select one or more deliveries to assign them together.</p>
    </div>
    <SelectionBar v-if="canAssign" class="mt-3" :selected="selection.chosen.value" @clear="selection.clear" @assign="assignChosen" />
    <div v-if="!deliveries.length" class="card mt-3 px-6 py-8 text-center text-sm font-semibold">No deliveries on this day</div>
    <template v-else>
      <div class="card relative mt-3 overflow-x-auto">
        <table class="data-table">
          <thead>
            <tr>
              <th v-if="canAssign" scope="col"><SelectBox label="Select all deliveries that need a rider" :checked="selection.hasAll.value" :disabled="!selection.selectable.value.length" @change="selection.toggleAll" /></th>
              <th v-for="column in COLUMNS" :key="column" scope="col">{{ column }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="delivery in deliveries" :key="delivery.id">
              <td v-if="canAssign">
                <SelectBox v-if="selection.canSelect(delivery)" :label="`Select ${delivery.request_code}`" :checked="selection.has(delivery)" @change="selection.toggle(delivery)" />
              </td>
              <td class="whitespace-nowrap"><RouterLink :to="{ name: 'delivery', params: { id: delivery.id } }" class="text-link">{{ delivery.request_code }}</RouterLink></td>
              <td>{{ delivery.patient.full_name }}</td>
              <td class="whitespace-nowrap">{{ TYPES[delivery.delivery_type] }}</td>
              <td class="whitespace-nowrap">
                <RouterLink v-if="delivery.delivery_list" :to="{ name: 'delivery-list', params: { id: delivery.delivery_list.id } }" class="text-link">{{ delivery.delivery_list.list_code }}</RouterLink>
                <template v-else>—</template>
              </td>
              <td class="whitespace-nowrap">{{ slotText(delivery.slot) }}</td>
              <td>{{ riderOf(delivery) }}</td>
              <td><DeliveryStatus :status="delivery.status" :rider-cancelled="Boolean(delivery.rider_cancelled)" /></td>
              <td>
                <div class="flex gap-2 whitespace-nowrap">
                  <RouterLink v-if="canAssign && selection.canSelect(delivery)" :to="{ name: 'schedule-assign', query: { delivery: delivery.id, from: 'schedule' } }" class="btn-outline">Assign rider</RouterLink>
                  <RouterLink v-if="canAssign && delivery.status === 'rider_assigned'" :to="{ name: 'schedule-reassign', params: { id: delivery.id }, query: { from: 'schedule' } }" class="btn-outline">Reassign</RouterLink>
                  <RouterLink v-if="canChangeDate(delivery)" :to="{ name: 'delivery-edit', params: { id: delivery.id } }" class="btn-outline">Change date</RouterLink>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PageButtons :meta="day.meta" @change="openPage" />
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import PageButtons from '@/components/ui/PageButtons.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { TYPES, riderOf, slotText } from '@/modules/deliveries/labels';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { RIDER_TYPES } from '@/modules/riders/labels';
import SelectBox from '@/modules/schedule/components/SelectBox.vue';
import SelectionBar from '@/modules/schedule/components/SelectionBar.vue';
import { useSelection } from '@/modules/schedule/composables';
import { availabilityOf, dayText, deliveriesText } from '@/modules/schedule/labels';
import { scheduleService } from '@/modules/schedule/services/scheduleService';
import { useAssignSelectionStore } from '@/modules/schedule/stores/assignSelection';
import { addDays, formatDate, formatDateTime } from '@/utils/format';

const COLUMNS = ['Request ID', 'Patient', 'Type', 'Delivery list', 'Time slot', 'Rider', 'Status', 'Action'];
const MAX_BOXES = 3;

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

const day = ref(null);
const page = ref(1);
const loading = ref(false);
const loadError = ref('');
const canAssign = computed(() => authStore.can('deliveries.assign'));

// The date is in the web address, so that a reload keeps it.
const wantedDate = computed(() => (typeof route.query.date === 'string' ? route.query.date : undefined));
const date = computed(() => wantedDate.value ?? day.value?.date ?? '');
const deliveries = computed(() => day.value?.deliveries ?? []);
const selection = useSelection(deliveries);
const cancelled = computed(() =>
  [...(day.value?.cancelled_by_riders ?? [])].sort((a, b) => b.rider_cancelled.cancelled_at.localeCompare(a.rider_cancelled.cancelled_at)),
);

const canChangeDate = (delivery) =>
  authStore.can('deliveries.edit') && delivery.delivery_type === 'normal' && ['scheduled', 'rider_assigned'].includes(delivery.status);

let latestRequest = 0;

async function load() {
  const request = ++latestRequest;
  loading.value = true;
  loadError.value = '';
  try {
    const { data } = await scheduleService.day({ date: wantedDate.value, page: page.value });
    // An older, slower answer must not replace a newer one.
    if (request !== latestRequest) return;
    day.value = data.data;
    if (day.value.deliveries.length === 0 && page.value > day.value.meta.last_page) openPage(day.value.meta.last_page);
  } catch (error) {
    if (request !== latestRequest) return;
    day.value = null;
    loadError.value = error.errors?.date?.[0] ?? 'The schedule could not be loaded. Try again.';
  } finally {
    if (request === latestRequest) loading.value = false;
  }
}

function openDay(newDate) {
  router.push({ name: 'schedule', query: newDate ? { date: newDate } : {} });
}

function openPage(newPage) {
  page.value = newPage;
  load();
}

function assignChosen() {
  useAssignSelectionStore().choose(selection.chosen.value, { name: 'schedule', query: { date: date.value } });
  router.push({ name: 'schedule-assign' });
}

watch(
  wantedDate,
  () => {
    // Not when another page opens.
    if (route.name === 'schedule') openPage(1);
  },
  { immediate: true },
);
</script>
