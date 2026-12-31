const inPatients = (permission, title) => ({ section: 'patients', permission, title });

export const patientRoutes = [
  {
    path: 'patients',
    name: 'patients',
    component: () => import('@/modules/patients/pages/PatientListPage.vue'),
    meta: inPatients('patients.view', 'Patients & customers'),
  },
  {
    path: 'patients/new',
    name: 'patient-add',
    component: () => import('@/modules/patients/pages/AddPatientPage.vue'),
    meta: inPatients('patients.edit', 'Add patient'),
  },
  {
    path: 'patients/:id',
    name: 'patient',
    component: () => import('@/modules/patients/pages/PatientRecordPage.vue'),
    props: true,
    meta: inPatients('patients.view', 'Patient record'),
  },
  {
    path: 'patients/:id/edit',
    name: 'patient-edit',
    component: () => import('@/modules/patients/pages/EditPatientPage.vue'),
    props: true,
    meta: inPatients('patients.edit', 'Edit patient'),
  },
  {
    path: 'settings/gp-surgeries',
    name: 'gp-surgeries',
    component: () => import('@/modules/patients/pages/GpSurgeriesPage.vue'),
    meta: { permission: 'settings.manage', title: 'GP surgeries' },
  },
];
