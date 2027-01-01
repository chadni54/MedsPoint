const inRiders = (title) => ({ section: 'riders', permission: 'riders.manage', title });

export const riderRoutes = [
  { path: 'riders', name: 'riders', component: () => import('@/modules/riders/pages/RidersPage.vue'), meta: inRiders('Riders') },
  { path: 'riders/new', name: 'rider-add', component: () => import('@/modules/riders/pages/AddRiderPage.vue'), meta: inRiders('Add rider') },
  { path: 'riders/:id', name: 'rider', component: () => import('@/modules/riders/pages/RiderPage.vue'), props: true, meta: inRiders('Rider') },
  { path: 'riders/:id/edit', name: 'rider-edit', component: () => import('@/modules/riders/pages/EditRiderPage.vue'), props: true, meta: inRiders('Edit rider') },
];
