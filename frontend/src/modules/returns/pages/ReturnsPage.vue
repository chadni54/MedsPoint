<template>
  <FilteredList
    title="Returns"
    description="Packages that riders bring back. Staff confirm each one when it is at the pharmacy."
    placeholder="Search by package ID, patient or rider"
    items="returns"
    empty-text="Packages appear here when staff choose Return to pharmacy for a failed delivery."
    :columns="['Package ID', 'Request ID', 'Patient', 'Rider', 'Rider comments', 'Returned on', 'Status', 'Action']"
    :store="useReturnListStore()"
    :search="returnService.search"
    rows-key="returns"
    :tabs="TABS"
  >
    <template #row="{ row }">
      <td class="whitespace-nowrap">{{ row.package.package_code }}</td>
      <td class="whitespace-nowrap">{{ row.delivery.request_code }}</td>
      <td class="break-words">{{ row.patient.full_name }}</td>
      <td>{{ row.rider.full_name }}</td>
      <td><span class="block max-w-60 truncate" :title="riderCommentOf(row)">{{ riderCommentOf(row) }}</span></td>
      <td class="whitespace-nowrap">
        <template v-if="row.brought_back_at">{{ formatDateTime(row.brought_back_at) }}</template>
        <!-- Staff can confirm a package that the rider did not record. -->
        <template v-else-if="row.confirmed_at">{{ formatDateTime(row.confirmed_at) }}</template>
        <template v-else>Not yet<span class="block text-slate-600">started {{ formatDateTime(row.started_at) }}</span></template>
      </td>
      <td><GreyBadge>{{ STATUSES[row.status] }}</GreyBadge></td>
      <td>
        <RouterLink :to="{ name: 'return', params: { id: row.id } }" :class="canConfirm(row) ? 'btn-primary' : 'btn-outline'">
          {{ canConfirm(row) ? 'Confirm' : 'View' }}<span class="sr-only"> {{ row.package.package_code }}</span>
        </RouterLink>
      </td>
    </template>
  </FilteredList>
</template>

<script setup>
import FilteredList from '@/components/ui/FilteredList.vue';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { STATUSES, TABS, riderCommentOf } from '@/modules/returns/labels';
import { returnService } from '@/modules/returns/services/returnService';
import { useReturnListStore } from '@/modules/returns/stores/returnList';
import GreyBadge from '@/modules/riders/components/GreyBadge.vue';
import { formatDateTime } from '@/utils/format';

const authStore = useAuthStore();
const canConfirm = ({ status }) => status === 'waiting' && authStore.can('deliveries.edit');
</script>
