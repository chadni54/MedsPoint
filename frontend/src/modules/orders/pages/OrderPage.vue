<template>
  <RouterLink :to="{ name: 'orders' }" class="text-link text-sm">← Orders</RouterLink>
  <ErrorBox v-if="loadError" class="mt-6">
    {{ loadError }}
    <button type="button" class="btn-outline" @click="load">Try again</button>
  </ErrorBox>
  <p v-if="!order && !loadError" role="status" class="mt-6 text-slate-600">Loading order…</p>
  <template v-if="order">
    <header class="mt-3 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold">
          {{ order.order_code }} <OrderStatus :status="isWaitingForStock ? 'not_enough_stock' : order.status" />
        </h1>
        <p class="mt-1 text-sm text-slate-600">{{ order.patient.full_name }} · {{ lastStep }}</p>
      </div>
      <div class="flex flex-wrap gap-3">
        <template v-if="order.status === 'received'">
          <RouterLink v-if="authStore.can('orders.edit')" :to="{ name: 'order-edit', params: { id: order.id } }" class="btn-outline">Edit order</RouterLink>
          <RouterLink v-if="isWaitingForStock && authStore.can('inventory.view')" :to="{ name: 'inventory-medicine', params: { id: firstShort.medicine_id } }" class="btn-primary">View in Inventory</RouterLink>
          <button v-if="!isWaitingForStock && canDispense" type="button" class="btn-primary" :disabled="loading" @click="run(start)">Start dispensing</button>
        </template>
        <template v-if="isChecking && canDispense">
          <RouterLink :to="{ name: 'orders' }" class="btn-outline">Save and continue later</RouterLink>
          <button type="button" class="btn-primary" :disabled="loading || savingTicks > 0" @click="run(finish)">Finish dispensing</button>
        </template>
        <RouterLink v-if="isDispensed && order.status === 'dispensing' && canDispense" :to="packLink(order.id, true)" class="btn-primary">Pack order</RouterLink>
        <OrderDelivery v-if="hasPackage && authStore.can('deliveries.view')" :key="order.id + order.status" :order="order" />
      </div>
    </header>

    <div class="mt-5 space-y-4 empty:hidden">
      <ErrorBox v-if="problem">
        <div>
          <p class="font-semibold">{{ problem.title }}</p>
          <p v-if="problem.text" class="font-normal">{{ problem.text }}</p>
        </div>
      </ErrorBox>
      <ErrorBox v-if="showsShortages">
        <div>
          <p v-for="row in order.shortages" :key="row.medicine" class="font-semibold">{{ row.medicine }}: {{ row.needed }} needed, {{ row.in_stock }} in stock</p>
          <p class="font-normal">{{ isWaitingForStock ? 'Order more stock. Dispensing can start when the stock is added.' : 'Order more stock. Dispensing can be finished when the stock is added.' }}</p>
        </div>
      </ErrorBox>
    </div>

    <div class="mt-5 grid items-start gap-4 lg:grid-cols-3">
      <div class="grid min-w-0 gap-4 text-sm md:grid-cols-2 lg:col-span-2">
        <section class="card p-5">
          <div class="flex items-baseline justify-between">
            <h2 class="font-semibold">Patient</h2>
            <RouterLink v-if="authStore.can('patients.view')" :to="{ name: 'patient', params: { id: order.patient.id } }" class="text-link">View patient</RouterLink>
          </div>
          <p class="mt-3">{{ order.patient.full_name }} · {{ order.patient.patient_code }}</p>
          <p class="mt-1">NHS {{ formatNhsNumber(order.patient.nhs_number) }}</p>
          <p class="mt-1">{{ formatMobile(order.patient.mobile) }}</p>
        </section>
        <section class="card p-5 break-words">
          <h2 class="font-semibold">Prescription</h2>
          <p class="mt-3">RXWeb ref {{ order.rxweb_order_ref }} · {{ formatDate(order.prescription_date) }}</p>
          <p class="mt-1">
            {{ origin(order) }}<template v-if="order.gp_request">
              · GP request
              <RouterLink v-if="authStore.can('gp_requests.view')" :to="{ name: 'gp-request', params: { id: order.gp_request.id } }" class="text-link">{{ order.gp_request.request_code }}</RouterLink>
              <template v-else>{{ order.gp_request.request_code }}</template>
            </template>
          </p>
          <p v-if="order.gp_surgery" class="mt-1"><template v-if="order.gp">{{ order.gp.full_name }} · </template>{{ order.gp_surgery.name }}</p>
          <p class="mt-1">{{ typeAndSupply(order) }}</p>
          <OrderPackage v-if="hasPackage && authStore.can('packages.view')" :key="order.id" :order-id="order.id" />
          <p v-if="order.note" class="mt-1">Note: {{ order.note }}</p>
          <p v-for="reminder in order.reminders" :key="reminder.id" class="mt-1">
            {{ reminder.next_reminder_on ? `Next reminder: ${formatDate(reminder.next_reminder_on)}` : `Reminder: ${REMINDER_STATUSES[reminder.status]}` }} ·
            <RouterLink :to="{ name: 'reminder', params: { id: reminder.id } }" class="text-link">View reminder</RouterLink>
          </p>
        </section>

        <section class="min-w-0 md:col-span-2">
          <h2 class="font-semibold">{{ isChecking ? 'Check each medicine' : 'Medicines' }}</h2>
          <div class="card relative mt-2 overflow-x-auto">
            <table class="data-table">
              <thead>
                <tr>
                  <th v-if="isChecking" scope="col">Checked</th>
                  <th scope="col">Medicine</th>
                  <th scope="col">Quantity</th>
                  <th v-if="showsEnd" scope="col">Ends on</th>
                  <th v-if="!isOver" scope="col">{{ isDispensed ? 'Stock left' : 'In stock' }}</th>
                  <th v-if="isChecking || hasDispensedBatches" scope="col">{{ isChecking ? 'Take from' : 'Batch' }}</th>
                  <th v-if="!isChecking" scope="col">Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in order.items" :key="item.id">
                  <td v-if="isChecking">
                    <input
                      type="checkbox"
                      class="h-4.5 w-4.5 accent-brand-600"
                      :checked="item.is_checked"
                      :disabled="!canDispense || loading"
                      :aria-label="`${item.label}, ${item.quantity_label}`"
                      @change="tick(item, $event)"
                    />
                  </td>
                  <td>{{ item.label }}</td>
                  <td class="whitespace-nowrap">{{ item.quantity_label }}</td>
                  <!-- The patient does not have a medicine whose delivery failed. -->
                  <td v-if="showsEnd" class="whitespace-nowrap">{{ order.status === 'failed' ? '—' : formatDate(item.ends_on) }}</td>
                  <td v-if="!isOver">{{ isDispensed ? item.stock_left : item.in_stock }}</td>
                  <td v-if="isChecking">
                    <BatchList :batches="batchesToTake(item)" :ends-on="item.ends_on" />
                    <button v-if="canDispense && item.batches.length > 1" type="button" class="text-link mt-1 cursor-pointer" :disabled="loading" @click="choosing = item">
                      Change<span class="sr-only"> the batches of {{ item.label }}</span>
                    </button>
                  </td>
                  <td v-else-if="hasDispensedBatches"><BatchList :batches="item.dispensed_batches" :ends-on="item.ends_on" /></td>
                  <td v-if="!isChecking"><OrderStatus :status="itemStatus(item)" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="isChecking" class="mt-3 text-slate-600" role="status">{{ checkedCount }} of {{ order.items.length }} medicines checked</p>
        </section>
      </div>
      <OrderProgress :order="order" />
    </div>
    <ChooseBatchesDialog v-if="choosing" :item="choosing" :picks="picksOf(choosing)" @chosen="chosen[choosing.id] = $event" @close="choosing = null" />
  </template>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import ErrorBox from '@/components/ui/ErrorBox.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import OrderDelivery from '@/modules/deliveries/components/OrderDelivery.vue';
import BatchList from '@/modules/orders/components/BatchList.vue';
import ChooseBatchesDialog from '@/modules/orders/components/ChooseBatchesDialog.vue';
import OrderProgress from '@/modules/orders/components/OrderProgress.vue';
import OrderStatus from '@/modules/orders/components/OrderStatus.vue';
import { useOrder } from '@/modules/orders/composables';
import { origin, typeAndSupply } from '@/modules/orders/labels';
import { orderService } from '@/modules/orders/services/orderService';
import OrderPackage from '@/modules/packages/components/OrderPackage.vue';
import { packLink } from '@/modules/packages/labels';
import { STATUSES as REMINDER_STATUSES } from '@/modules/reminders/labels';
import { useFlashStore } from '@/stores/flash';
import { formatDate, formatDateTime, formatDayOf, formatMobile, formatNhsNumber } from '@/utils/format';

const props = defineProps({ id: { type: String, required: true } });

const authStore = useAuthStore();
const flash = useFlashStore();
const { order, loadError, load } = useOrder(() => props.id);

const loading = ref(false);
const savingTicks = ref(0);
// { title, text }
const problem = ref(null);

// Order item ID => the batches that staff chose. Without it, Medspoint's proposal counts.
const chosen = reactive({});
// The item whose batches are being chosen.
const choosing = ref(null);

const canDispense = computed(() => authStore.can('orders.dispense'));
const isDispensed = computed(() => order.value.dispensed_at !== null);
const isWaitingForStock = computed(() => order.value.status === 'received' && order.value.shortages.length > 0);
const isChecking = computed(() => order.value.status === 'dispensing' && !isDispensed.value);
// The columns follow the wireframes: stock until the order leaves, end dates when it waits or is over.
const isOver = computed(() => ['delivered', 'failed'].includes(order.value.status));
const hasPackage = computed(() => !['received', 'dispensing'].includes(order.value.status));
const showsEnd = computed(() => order.value.status !== 'dispensing' && order.value.status !== 'packed');
const showsShortages = computed(() => order.value.shortages.length > 0 && (isWaitingForStock.value || isChecking.value));
const firstShort = computed(() => order.value.items.find((item) => item.quantity > item.in_stock));
const hasDispensedBatches = computed(() => order.value.items.some((item) => item.dispensed_batches.length > 0));
const checkedCount = computed(() => order.value.items.filter((item) => item.is_checked).length);

const at = (time) => formatDateTime(time).replace(' ', ' at ');
const lastStep = computed(() => {
  const { status, entered_at: entered, dispensing_started_at: started, dispensed_at: dispensed } = order.value;
  if (status === 'dispensing') return dispensed ? `dispensed on ${at(dispensed)}` : `started on ${at(started)}`;
  return `entered on ${formatDayOf(entered)}`;
});

function itemStatus(item) {
  if (isOver.value) return order.value.status;
  if (isDispensed.value) return 'dispensed';
  return item.quantity > item.in_stock ? 'not_enough_stock' : 'in_stock';
}

/** A choice that no longer fits the stock is dropped, so the page shows what Finish will use. */
function picksOf(item) {
  const picks = chosen[item.id];
  const fits = picks?.every(({ batch_id: id, quantity }) => item.batches.some((batch) => batch.id === id && batch.quantity >= quantity));
  return fits ? picks : item.suggested_batches;
}

const batchesToTake = (item) => picksOf(item).map(({ batch_id: id, quantity }) => ({ ...item.batches.find((batch) => batch.id === id), quantity }));

/** Every answer ends with a fresh order, also a refusal: somebody else may have changed it. */
async function run(action) {
  if (loading.value) return;
  loading.value = true;
  problem.value = null;
  flash.clear();
  try {
    await action();
  } catch (error) {
    // The box with the missing stock says it already.
    if (error.code !== 'NOT_ENOUGH_STOCK') problem.value = describe(error);
  }
  await load();
  loading.value = false;
}

function describe(error) {
  if (error.code !== 'MEDICINES_NOT_CHECKED') return { title: error.message };

  const [title, text] = error.message.split('. ');
  return { title, text };
}

const start = () => orderService.startDispensing(order.value.id);

async function finish() {
  const { data } = await orderService.finishDispensing(
    order.value.id,
    order.value.items.flatMap((item) => picksOf(item).map((pick) => ({ item_id: item.id, ...pick }))),
  );
  flash.show(data.message, 'Next step: pack the medicine and attach the barcode.');
}

/** Each tick is saved at once, so nothing is lost when the page is closed. */
async function tick(item, event) {
  const isChecked = event.target.checked;
  item.is_checked = isChecked;
  savingTicks.value++;
  problem.value = null;
  try {
    await orderService.check(order.value.id, item.id, isChecked);
  } catch (error) {
    problem.value = { title: `${item.label} was not saved`, text: error.message };
    await load();
  } finally {
    savingTicks.value--;
  }
}
</script>
