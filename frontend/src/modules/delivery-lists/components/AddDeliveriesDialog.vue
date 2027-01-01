<template>
  <BaseDialog ref="dialog" wide :title="`Add deliveries to ${list.list_code}`" @close="emit('close')">
    <p class="mt-1 mb-4 text-sm text-slate-600">{{ TYPES[list.delivery_type] }} · {{ formatDate(list.delivery_date) }}</p>
    <form novalidate @submit.prevent="save">
      <DeliveryChoices ref="choices" v-model="chosen" :type="list.delivery_type" :date="list.delivery_date" />
      <FieldError :message="message || Object.values(errors)[0]?.[0]" />
      <div class="mt-6 flex justify-end gap-3">
        <button type="button" class="btn-outline" @click="dialog.close()">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="loading || !chosen.length">{{ loading ? 'Saving…' : chosen.length ? `Add ${deliveriesText(chosen.length)}` : 'Add deliveries' }}</button>
      </div>
    </form>
  </BaseDialog>
</template>

<script setup>
import { ref } from 'vue';
import BaseDialog from '@/components/ui/BaseDialog.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { useFormSubmit } from '@/composables/useFormSubmit';
import { TYPES } from '@/modules/deliveries/labels';
import DeliveryChoices from '@/modules/delivery-lists/components/DeliveryChoices.vue';
import { deliveryListService } from '@/modules/delivery-lists/services/deliveryListService';
import { deliveriesText } from '@/modules/schedule/labels';
import { useFlashStore } from '@/stores/flash';
import { formatDate } from '@/utils/format';

const props = defineProps({ list: { type: Object, required: true } });
const emit = defineEmits(['close', 'saved']);

const flash = useFlashStore();
const dialog = ref(null);
const choices = ref(null);
const chosen = ref([]);

const { errors, message, loading, submit } = useFormSubmit(async () => {
  const { data } = await deliveryListService.add(props.list.id, chosen.value);
  flash.show(data.message);
  emit('saved');
  dialog.value?.close();
});

async function save() {
  await submit();
  // One of them is not free any more, so show the present ones.
  if (errors.value.delivery_ids) choices.value?.load();
}
</script>
