import { defineListFilters } from '@/stores/listFilters';

export const useUsersPageStore = defineListFilters('usersPage', { search: '', role: '', status: '' });
