const inGpRequests = (permission, title) => ({ section: 'gp-requests', permission, title });

export const gpRequestRoutes = [
  {
    path: 'gp-requests',
    name: 'gp-requests',
    component: () => import('@/modules/gp-requests/pages/GpRequestListPage.vue'),
    meta: inGpRequests('gp_requests.view', 'GP requests'),
  },
  {
    path: 'gp-requests/new',
    name: 'gp-request-choose-patient',
    component: () => import('@/modules/gp-requests/pages/ChoosePatientPage.vue'),
    meta: inGpRequests('gp_requests.edit', 'New GP request'),
  },
  {
    path: 'gp-requests/new/:patientId',
    name: 'gp-request-add',
    component: () => import('@/modules/gp-requests/pages/NewGpRequestPage.vue'),
    props: true,
    meta: inGpRequests('gp_requests.edit', 'New GP request'),
  },
  {
    path: 'gp-requests/:id',
    name: 'gp-request',
    component: () => import('@/modules/gp-requests/pages/GpRequestPage.vue'),
    props: true,
    meta: inGpRequests('gp_requests.view', 'GP request'),
  },
  {
    path: 'gp-requests/:id/review',
    name: 'gp-request-review',
    component: () => import('@/modules/gp-requests/pages/ReviewGpRequestPage.vue'),
    props: true,
    meta: inGpRequests('gp_requests.edit', 'Review GP request'),
  },
  {
    path: 'gp-requests/:id/decision',
    name: 'gp-request-decision',
    component: () => import('@/modules/gp-requests/pages/RecordDecisionPage.vue'),
    props: true,
    // As drawn: staff work inside the patient record here.
    meta: { section: 'patients', permission: 'gp_requests.decide', title: 'Record GP decision' },
  },
];
