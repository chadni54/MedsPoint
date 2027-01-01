<template>
  <FilteredList
    title="Failed deliveries"
    description="Deliveries that riders could not complete. Staff reschedule them or return the package to the pharmacy."
    placeholder="Search by request ID, patient or rider"
    items="failed deliveries"
    empty-text="They appear here when a rider could not complete a delivery."
    :columns="['Request ID', 'Patient', 'Rider', 'Failure reason', 'Attempted on', 'Status', 'Action']"
    :store="useFailedDeliveryListStore()"
    :search="failedDeliveryService.search"
    rows-key="failures"
    :tabs="TABS"
    :choices="[{ field: 'reason', label: 'Reason', options: REASONS }]"
  >
    <template v-if="authStore.can('deliveries.edit')" #action>
      <RouterLink :to="{ name: 'failed-delivery-record' }" class="btn-primary">Record failed delivery</RouterLink>
    </template>
    <template #row="{ row }">
      <td class="whitespace-nowrap">{{ row.delivery.request_code }}</td>
      <td class="break-words">{{ row.patient.full_name }}</td>
      <td>{{ row.rider.full_name }}</td>
      <td>{{ REASONS[row.reason] }}</td>
      <td class="whitespace-nowrap">{{ formatDateTime(row.attempted_at) }}</td>
      <td><GreyBadge>{{ STATUSES[row.status] }}</GreyBadge></td>
      <td>
        <RouterLink :to="{ name: 'failed-delivery', params: { id: row.id } }" :class="row.status === 'needs_review' ? 'btn-primary' : 'btn-outline'">
          {{ row.status === 'needs_review' ? 'Review' : 'View' }}<span class="sr-only"> {{ row.delivery.request_code }}</span>
        </RouterLink>
      </td>
    </template>
  </FilteredList>
</template>

<script setup>
import FilteredList from '@/components/ui/FilteredList.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { REASONS, STATUSES, TABS } from '@/modules/failed-deliveries/labels';
import { failedDeliveryService } from '@/modules/failed-deliveries/services/failedDeliveryService';
import { useFailedDeliveryListStore } from '@/modules/failed-deliveries/stores/failedDeliveryList';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { formatDateTime } from '@/utils/format';

const authStore = useAuthStore();
</script>
