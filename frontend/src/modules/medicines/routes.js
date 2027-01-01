const inMedicines = (permission, title) => ({ section: 'medicines', permission, title });

export const medicineRoutes = [
  {
    path: 'medicines',
    name: 'medicines',
    component: () => import('@/modules/medicines/pages/MedicinesPage.vue'),
    meta: inMedicines('medicines.view', 'Medicines'),
  },
  {
    path: 'medicines/new',
    name: 'medicine-new',
    component: () => import('@/modules/medicines/pages/AddMedicinePage.vue'),
    meta: inMedicines('medicines.manage', 'Add medicine'),
  },
  {
    path: 'medicines/:id',
    name: 'medicine',
    component: () => import('@/modules/medicines/pages/MedicinePage.vue'),
    props: true,
    meta: inMedicines('medicines.view', 'Medicine details'),
  },
  {
    path: 'medicines/:id/edit',
    name: 'medicine-edit',
    component: () => import('@/modules/medicines/pages/EditMedicinePage.vue'),
    props: true,
    meta: inMedicines('medicines.manage', 'Edit medicine'),
  },
];
