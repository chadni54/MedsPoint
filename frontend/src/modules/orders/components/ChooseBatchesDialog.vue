<template>
  <BaseDialog ref="dialog" :title="`Batches of ${item.label}`" @close="emit('close')">
    <form class="mt-2" novalidate @submit.prevent="save">
      <p class="text-sm text-slate-700">Enter how many you take from each batch: {{ item.quantity_label }} in total.</p>
      <table class="data-table mt-4">
        <thead>
          <tr><th scope="col">Batch</th><th scope="col">Expires</th><th scope="col">In stock</th><th scope="col">Take</th></tr>
        </thead>
        <tbody>
          <tr v-for="batch in item.batches" :key="batch.id">
            <td>{{ batch.batch_number || 'No batch number' }}</td>
            <td class="whitespace-nowrap">{{ batch.expires_on ? formatDate(batch.expires_on) : '—' }}</td>
            <td>{{ batch.quantity }}</td>
            <td>
              <input
                v-model="amounts[batch.id]"
                inputmode="numeric"
                autocomplete="off"
                maxlength="5"
                class="h-10 w-20 rounded-md border border-slate-500 px-2 focus:outline-2 focus:outline-brand-600"
                :aria-label="`Take from ${batch.batch_number || 'the stock without a batch number'}`"
              />
            </td>
          </tr>
        </tbody>
      </table>
      <FieldError :message="message" />
      <div class="mt-5 flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary">Use these batches</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { reactive, ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { formatDate } from '@/utils/format';

const props = defineProps({
  item: { type: Object, required: true },
  // { batch_id, quantity }
  picks: { type: Array, required: true },
});
const emit = defineEmits(['chosen', 'close']);

const dialog = ref(null);
const message = ref('');
const amounts = reactive(Object.fromEntries(props.item.batches.map(({ id }) => [id, String(props.picks.find((pick) => pick.batch_id === id)?.quantity ?? '')])));

/** Only a first check. The server looks at the stock again at Finish dispensing. */
function save() {
  const picks = props.item.batches.map((batch) => ({ batch, quantity: Number(amounts[batch.id].trim() || 0) }));
  const wrong = picks.find(({ batch, quantity }) => !Number.isInteger(quantity) || quantity < 0 || quantity > batch.quantity);
  const total = picks.reduce((sum, { quantity }) => sum + quantity, 0);

  if (wrong) {
    message.value = `${wrong.batch.batch_number || 'No batch number'}: enter a whole number from 0 to ${wrong.batch.quantity}.`;
  } else if (total !== props.item.quantity) {
    message.value = `You chose ${total}. This order needs ${props.item.quantity_label}.`;
  } else {
    emit('chosen', picks.filter(({ quantity }) => quantity > 0).map(({ batch, quantity }) => ({ batch_id: batch.id, quantity })));
    dialog.value.close();
  }
}
</script>
