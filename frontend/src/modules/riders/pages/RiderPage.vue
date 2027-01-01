<template>
  <RouterLink :to="{ name: 'riders' }" class="text-link text-sm">← Riders</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!rider && !loadError" role="status" class="mt-6 text-slate-600">Loading rider…</p>
  <template v-if="rider">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">{{ rider.full_name }} <GreyBadge>{{ RIDER_STATUSES[rider.status] }}</GreyBadge></h1>
        <p class="mt-1 text-sm text-slate-600">{{ rider.rider_code }} · {{ RIDER_TYPES[rider.rider_type] }} · added on {{ formatDayOf(rider.created_at) }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="isActive" type="button" class="btn-outline" @click="openDialog = 'deactivate'">Mark inactive</button>
        <button v-else type="button" class="btn-outline" @click="openDialog = 'activate'">Mark active</button>
        <button v-if="isActive && authStore.can('riders.reset_pin')" type="button" class="btn-outline" @click="openDialog = 'reset'">Reset PIN</button>
        <RouterLink :to="{ name: 'rider-edit', params: { id: rider.id } }" class="btn-primary">Edit rider</RouterLink>
      </div>
    </header>

    <div class="mt-5 grid items-start gap-4 text-sm md:grid-cols-2">
      <section class="card p-5">
        <h2 class="font-semibold">Rider</h2>
        <p class="mt-3">Contact number: {{ formatMobile(rider.phone) }}</p>
        <p class="mt-1">Rider type: {{ RIDER_TYPES[rider.rider_type] }}</p>
        <p class="mt-1">Availability: {{ availability }}</p>
      </section>
      <section class="card p-5">
        <h2 class="font-semibold">Rider app log in</h2>
        <p class="mt-3">Rider ID: {{ rider.rider_code }}</p>
        <template v-if="newRiderPin">
          <p class="mt-1">Temporary PIN: <strong class="text-lg tracking-wider">{{ formatPin(newRiderPin) }}</strong></p>
          <p class="mt-1">The rider chooses a new PIN at first log in</p>
        </template>
        <p v-else-if="!isActive" class="mt-1">An inactive rider cannot log in</p>
        <p v-else-if="rider.pin_status === 'locked'" class="mt-1 font-medium text-red-800">PIN: locked. Reset it to let the rider log in.</p>
        <p v-else-if="rider.pin_status === 'temporary'" class="mt-1">PIN: temporary, not used yet</p>
        <p v-else class="mt-1">PIN: set by the rider, staff cannot see it</p>
        <p class="mt-1 text-slate-600">Locks after 5 wrong tries</p>
      </section>
    </div>

    <RiderDeliveries v-if="canViewDeliveries" v-model:only-open="showsOpen" :rider-id="rider.id" />

    <DeactivateDialog v-if="openDialog === 'deactivate'" :rider="rider" :can-view-deliveries="canViewDeliveries" @saved="load" @view-deliveries="showsOpen = true" @close="openDialog = ''" />
    <ConfirmDialog v-if="openDialog === 'activate'" :title="`Mark ${rider.full_name} active?`" confirm-label="Mark active" :action="activate" @close="openDialog = ''">
      The rider gets a new temporary PIN.
    </ConfirmDialog>
    <ConfirmDialog v-if="openDialog === 'reset'" :title="`Reset the PIN for ${rider.full_name}?`" confirm-label="Reset PIN" :action="resetPin" @close="openDialog = ''">
      <p>The old PIN stops working. Medspoint creates a temporary PIN.</p>
      <p class="mt-2">Use this when the rider forgot the PIN or the PIN is locked.</p>
    </ConfirmDialog>
    <!-- After the box above has closed, so that there is only one. -->
    <TemporaryPinDialog v-if="shownPin && !openDialog" :name="rider.full_name" :pin="shownPin" @close="temporaryPin.clear()" />
  </template>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import DeactivateDialog from '@/modules/riders/components/DeactivateDialog.vue';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import RiderDeliveries from '@/modules/riders/components/RiderDeliveries.vue';
import TemporaryPinDialog from '@/modules/riders/components/TemporaryPinDialog.vue';
import { useRider } from '@/modules/riders/composables';
import { RIDER_STATUSES, RIDER_TYPES, formatPin } from '@/modules/riders/labels';
import { riderService } from '@/modules/riders/services/riderService';
import { useTemporaryPinStore } from '@/modules/riders/stores/temporaryPin';
import { formatDayOf, formatMobile } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const temporaryPin = useTemporaryPinStore();
const { rider, loadError, load } = useRider(() => props.id);
const openDialog = ref('');
const showsOpen = ref(false);

const isActive = computed(() => rider.value.status === 'active');
const canViewDeliveries = computed(() => authStore.can('deliveries.view'));
const availability = computed(() => {
  if (!rider.value.is_available) return 'Not available, set by the rider';
  return rider.value.availability_changed_at ? 'Available, set by the rider' : 'Available by default';
});

// A new rider's PIN is on the page, next to the rider ID. Every other one is in a box.
const pinHere = computed(() => (temporaryPin.current?.riderId === props.id ? temporaryPin.current : null));
const newRiderPin = computed(() => (pinHere.value?.isNewRider ? pinHere.value.pin : ''));
const shownPin = computed(() => (pinHere.value && !pinHere.value.isNewRider ? pinHere.value.pin : ''));

async function savePin(request) {
  const { data } = await request;
  temporaryPin.keep(props.id, data.data.temporary_pin);
  // Without waiting: the PIN must show even if this fails.
  load();
}
const activate = () => savePin(riderService.activate(props.id, rider.value.version));
const resetPin = () => savePin(riderService.resetPin(props.id));

onBeforeRouteLeave(
  () => !pinHere.value || !authStore.isAuthenticated || window.confirm('The temporary PIN is shown only once. Did you give it to the rider?'),
);
onBeforeUnmount(() => temporaryPin.clear());
</script>
