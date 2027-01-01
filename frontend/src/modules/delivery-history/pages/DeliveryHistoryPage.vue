<template>
  <FilteredList
    title="Delivery history"
    description="Every delivery with its rider, status, times and comments."
    placeholder="Search by request ID, order ID or patient"
    items="deliveries"
    empty-text="There is none in the last 30 days. Choose Date: All to see every delivery, also later ones."
    :columns="['Request ID', 'Order ID', 'Patient', 'Rider', 'Type', 'Delivery date', 'Status', 'Last updated', 'Action']"
    :store="useDeliveryHistoryListStore()"
    :search="deliveryHistoryService.search"
    rows-key="deliveries"
    :choices="CHOICES"
  >
    <template #row="{ row }">
      <td class="whitespace-nowrap">{{ row.request_code }}</td>
      <td class="whitespace-nowrap">{{ row.order.order_code }}</td>
      <td class="break-words">{{ row.patient.full_name }}</td>
      <td>{{ row.rider?.full_name ?? '—' }}</td>
      <td class="whitespace-nowrap">{{ TYPES[row.delivery_type] }}</td>
      <td class="whitespace-nowrap">{{ formatDate(row.delivery_date) }}</td>
      <td><DeliveryStatus :status="row.status === 'delivered_to_neighbour' ? 'delivered' : row.status" /></td>
      <td class="whitespace-nowrap">{{ formatDateTime(row.status_changed_at) }}</td>
      <td>
        <RouterLink :to="{ name: 'delivery-history-details', params: { id: row.id } }" class="btn-outline">View<span class="sr-only"> {{ row.request_code }}</span></RouterLink>
      </td>
    </template>
  </FilteredList>
</template>

<script setup>
import FilteredList from '@/components/ui/FilteredList.vue';
import DeliveryStatus from '@/modules/deliveries/components/DeliveryStatus.vue';
import { STATUSES, TYPES } from '@/modules/deliveries/labels';
import { deliveryHistoryService } from '@/modules/delivery-history/services/deliveryHistoryService';
import { useDeliveryHistoryListStore } from '@/modules/delivery-history/stores/deliveryHistoryList';
import { formatDate, formatDateTime } from '@/utils/format';

const CHOICES = [
  { field: 'status', label: 'Status', options: STATUSES },
  { field: 'type', label: 'Type', options: TYPES },
];
</script>
