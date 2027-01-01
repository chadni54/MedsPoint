<template>
  <RouterLink :to="{ name: 'patients' }" class="text-link text-sm">← Patients &amp; customers</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-else-if="!patient" role="status" class="mt-6 text-slate-600">Loading patient…</p>
  <template v-else>
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-2 text-2xl font-semibold">
          {{ patient.full_name }}
          <StatusBadge v-if="!isActive" status="inactive" />
          <PatientFlags :duplicate="patient.possible_duplicates.length > 0" :no-address="!hasAddress" @compare="dialog = 'link'" />
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          {{ patient.patient_code }} · NHS {{ formatNhsNumber(patient.nhs_number)
          }}<template v-if="patient.rxweb_reference"> · RXWeb ref {{ patient.rxweb_reference }}</template>
        </p>
      </div>
      <div class="flex flex-wrap gap-3">
        <button v-if="authStore.can('patients.change_status')" type="button" class="btn-outline" @click="dialog = 'status'">
          {{ isActive ? 'Mark inactive' : 'Make active' }}
        </button>
        <RouterLink v-if="canEdit" :to="{ name: 'patient-edit', params: { id: patient.id } }" class="btn-outline">Edit patient</RouterLink>
        <template v-if="authStore.can('gp_requests.edit')">
          <button v-if="requestRefusal(patient)" type="button" class="btn-outline" disabled :title="requestRefusal(patient)">Create GP request</button>
          <RouterLink v-else :to="{ name: 'gp-request-add', params: { patientId: patient.id } }" class="btn-outline">Create GP request</RouterLink>
        </template>
        <template v-if="authStore.can('deliveries.edit')">
          <button v-if="deliveryRefusal" type="button" class="btn-outline" disabled :title="deliveryRefusal">Create delivery request</button>
          <RouterLink v-else :to="{ name: 'delivery-add', query: { patient: patient.id } }" class="btn-outline">Create delivery request</RouterLink>
        </template>
        <template v-if="authStore.can('orders.edit')">
          <RouterLink v-if="isActive" :to="{ name: 'order-add', query: { patient: patient.id } }" class="btn-primary">Enter order</RouterLink>
          <button v-else type="button" class="btn-primary" disabled :title="INACTIVE">Enter order</button>
        </template>
      </div>
    </header>

    <ErrorBox v-if="!isActive" class="mt-5">{{ INACTIVE }}</ErrorBox>
    <ErrorBox v-if="actionError" class="mt-5">{{ actionError }}</ErrorBox>

    <div class="mt-6 grid gap-4 text-sm lg:grid-cols-3">
      <section class="card p-5">
        <h2 class="font-semibold">Contact &amp; address</h2>
        <p class="mt-3 break-words">{{ formatMobile(patient.mobile) }}<template v-if="patient.email"> · {{ patient.email }}</template></p>
        <p v-if="!hasAddress" class="mt-2 flex items-center gap-1 font-medium text-red-800">
          <ExclamationTriangleIcon class="h-4 w-4" aria-hidden="true" />No address on record
        </p>
        <ul v-else class="mt-2 space-y-2">
          <li v-for="address in patient.addresses" :key="address.id">
            {{ addressLine(address) }}
            <span class="text-slate-600">({{ address.is_primary ? 'primary' : (address.label ?? 'other address') }}{{
              address.is_primary && address.label ? `, ${address.label}` : ''
            }})</span>
            <span v-if="canEdit" class="mt-0.5 flex gap-3">
              <button type="button" :class="LINK" :aria-label="`Edit ${address.address}`" @click="openAddress(address)">Edit</button>
              <button v-if="!address.is_primary" type="button" :class="LINK" :aria-label="`Make ${address.address} primary`" @click="makePrimary(address)">
                Make primary
              </button>
              <button type="button" :class="LINK" :aria-label="`Remove ${address.address}`" @click="askRemove(address)">Remove</button>
            </span>
          </li>
        </ul>
        <button v-if="canEdit" type="button" :class="[LINK, 'mt-3']" @click="openAddress(null)">+ Add address</button>
      </section>

      <section class="card p-5">
        <h2 class="font-semibold">GP &amp; prescription</h2>
        <p class="mt-3">{{ patient.gp_surgery.name }}<template v-if="patient.gp"> · {{ patient.gp.full_name }}</template></p>
        <p v-if="!patient.gp_surgery.is_active" class="mt-1 flex items-start gap-1 font-medium text-red-800">
          <ExclamationTriangleIcon class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />This GP surgery is inactive. Choose another one in Edit patient.
        </p>
        <p class="mt-1">Prescription type: {{ PRESCRIPTION_TYPES[patient.prescription_type] }}</p>
        <p class="mt-1">Next GP review: {{ patient.next_gp_review ? formatDate(patient.next_gp_review) : '—' }}</p>
        <p class="mt-1">Delivery messages: SMS, then email</p>
        <p class="mt-1">Medicine reminders: {{ patient.reminders_allowed ? 'By email' : 'None, the patient asked for no reminders' }}</p>
        <p v-if="patient.delivery_note" class="mt-1 break-words">Delivery note: {{ patient.delivery_note }}</p>
        <p class="mt-1 text-slate-600">Added by {{ patient.created_by }}, {{ formatDayOf(patient.created_at) }}</p>
      </section>

      <section v-if="authStore.can('deliveries.view')" class="card p-5">
        <h2 class="font-semibold">Current delivery</h2>
        <CurrentDelivery :key="patient.id" :patient-id="patient.id" />
        <p v-if="!hasAddress" class="mt-1 text-slate-600">Blocked until an address is added</p>
      </section>
    </div>

    <section v-if="patient.linked_records.length" class="card mt-4 p-5 text-sm">
      <h2 class="font-semibold">Linked records</h2>
      <ul class="mt-2 space-y-2">
        <li v-for="record in patient.linked_records" :key="record.id" class="flex flex-wrap items-center gap-x-3">
          <span>
            {{ record.patient_code }} · {{ record.full_name }} · NHS {{ formatNhsNumber(record.nhs_number) }} · {{ formatMobile(record.mobile)
            }}<template v-for="address in record.addresses" :key="address.id"> · {{ addressLine(address) }}</template>
          </span>
          <button v-if="authStore.can('patients.link')" type="button" :class="LINK" @click="askUndo(record)">Undo link</button>
        </li>
      </ul>
    </section>

    <div role="tablist" aria-label="Patient details" class="mt-8 flex gap-6 overflow-x-auto border-b border-slate-300 text-sm">
      <button
        v-for="tab in TABS"
        :id="`tab-${tab.id}`"
        :key="tab.id"
        type="button"
        role="tab"
        aria-controls="tab-panel"
        :aria-selected="tab.id === openTab"
        :tabindex="tab.id === openTab ? 0 : -1"
        class="cursor-pointer border-b-2 px-1 pb-2 whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600"
        :class="tab.id === openTab ? 'border-brand-600 font-semibold' : 'border-transparent text-slate-600'"
        @click="openTab = tab.id"
        @keydown.right="moveTab(1)"
        @keydown.left="moveTab(-1)"
      >
        {{ tab.label }}
      </button>
    </div>
    <div id="tab-panel" role="tabpanel" :aria-labelledby="`tab-${openTab}`" class="mt-5">
      <ChangeHistory v-if="openTab === 'changes'" :patient="patient" />
      <PatientRequests v-else-if="openTab === 'gp-requests'" :key="patient.id" :patient-id="patient.id" />
      <PatientOrders v-else-if="openTab === 'orders'" :key="patient.id" :patient-id="patient.id">
        <template #empty>
          Enter the order when the prescription arrives in RXWeb.
          <template v-if="!hasAddress">Add an address before you create a delivery request.</template>
        </template>
      </PatientOrders>
      <PatientDeliveries v-else-if="openTab === 'deliveries'" :key="patient.id" :patient-id="patient.id" />
      <PatientReminders v-else-if="openTab === 'reminders'" :key="patient.id" :patient="patient" />
      <!-- Each module replaces its empty text with its own list. -->
      <div v-else class="card px-6 py-10 text-center">
        <p class="font-semibold">{{ currentTab.empty }}</p>
      </div>
    </div>

    <StatusDialog v-if="dialog === 'status'" :patient="patient" @saved="load" @close="dialog = null" />
    <LinkDialog v-if="dialog === 'link'" :patient="patient" @close="closeLink" />
    <AddressDialog v-if="dialog === 'address'" :patient-id="patient.id" :address="chosen" @saved="load" @close="dialog = null" />
    <ConfirmDialog v-if="dialog === 'remove'" title="Remove this address?" confirm-label="Remove address" :action="removeAddress" @close="dialog = null">
      {{ addressLine(chosen) }}. Deliveries that already exist keep it.
    </ConfirmDialog>
    <ConfirmDialog v-if="dialog === 'undo'" title="Undo this link?" confirm-label="Undo link" :action="undoLink" @close="dialog = null">
      {{ chosen.patient_code }} and {{ patient.patient_code }} will show as two separate records again.
    </ConfirmDialog>
  </template>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue';
import { useRoute } from 'vue-router';
import { ExclamationTriangleIcon } from '@heroicons/vue/16/solid';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import CurrentDelivery from '@/modules/deliveries/components/CurrentDelivery.vue';
import PatientDeliveries from '@/modules/deliveries/components/PatientDeliveries.vue';
import PatientRequests from '@/modules/gp-requests/components/PatientRequests.vue';
import PatientOrders from '@/modules/orders/components/PatientOrders.vue';
import AddressDialog from '@/modules/patients/components/AddressDialog.vue';
import ChangeHistory from '@/modules/patients/components/ChangeHistory.vue';
import LinkDialog from '@/modules/patients/components/LinkDialog.vue';
import PatientFlags from '@/modules/patients/components/PatientFlags.vue';
import StatusBadge from '@/modules/patients/components/StatusBadge.vue';
import StatusDialog from '@/modules/patients/components/StatusDialog.vue';
import { usePatient } from '@/modules/patients/composables';
import { INACTIVE, PRESCRIPTION_TYPES, addressLine, requestRefusal } from '@/modules/patients/labels';
import { patientService } from '@/modules/patients/services/patientService';
import PatientReminders from '@/modules/reminders/components/PatientReminders.vue';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDayOf, formatMobile, formatNhsNumber } from '@/utils/format';

const LINK = 'text-link cursor-pointer text-sm';
const ALL_TABS = [
  { id: 'orders', label: 'Orders', permission: 'orders.view' },
  { id: 'deliveries', label: 'Deliveries', permission: 'deliveries.view' },
  { id: 'gp-requests', label: 'GP requests', permission: 'gp_requests.view' },
  { id: 'reminders', label: 'Reminders', permission: 'reminders.view' },
  { id: 'messages', label: 'Messages', empty: 'No messages yet' },
  { id: 'changes', label: 'Change history' },
];

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const flash = useFlashStore();
const { patient, loadError, load } = usePatient(() => props.id, 'patient');

const TABS = ALL_TABS.filter((tab) => !tab.permission || authStore.can(tab.permission));
// Other pages can open a tab, such as ?tab=gp-requests after a request was sent.
const openTab = ref(TABS.find((tab) => tab.id === useRoute().query.tab)?.id ?? TABS[0].id);
const dialog = ref(null);
// The address or linked record that the open dialog is about.
const chosen = ref(null);
const actionError = ref('');

const canEdit = computed(() => authStore.can('patients.edit'));
const isActive = computed(() => patient.value.status === 'active');
const hasAddress = computed(() => patient.value.addresses.length > 0);
const deliveryRefusal = computed(() => {
  if (!isActive.value) return INACTIVE;
  return hasAddress.value ? '' : 'Blocked until an address is added';
});
const currentTab = computed(() => TABS.find((tab) => tab.id === openTab.value));

async function moveTab(step) {
  const index = TABS.indexOf(currentTab.value);
  openTab.value = TABS[(index + step + TABS.length) % TABS.length].id;
  await nextTick();
  document.getElementById(`tab-${openTab.value}`).focus();
}

function open(name, item) {
  chosen.value = item;
  dialog.value = name;
}

const openAddress = (address) => open('address', address);
const askRemove = (address) => open('remove', address);
const askUndo = (record) => open('undo', record);

async function makePrimary(address) {
  actionError.value = '';
  try {
    await patientService.updateAddress(patient.value.id, address.id, { is_primary: true });
    flash.show('Primary address changed', addressLine(address));
    await load();
  } catch (error) {
    actionError.value = error.message;
  }
}

async function removeAddress() {
  await patientService.removeAddress(patient.value.id, chosen.value.id);
  flash.show('Address removed', 'You can see the change in Change history.');
  await load();
}

async function undoLink() {
  await patientService.undoLink(chosen.value.id);
  flash.show('Link undone', `${chosen.value.patient_code} is a separate record again.`);
  await load();
}

function closeLink(changed) {
  dialog.value = null;
  if (changed) load();
}
</script>
