export const medicineRoutes = [
  {
    path: 'settings/medicines',
    name: 'medicines',
    component: () => import('@/modules/medicines/pages/MedicinesPage.vue'),
    meta: { permission: 'settings.manage', title: 'Medicines' },
  },
];
