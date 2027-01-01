const inFailed = (permission, title) => ({ section: 'failed-deliveries', permission, title });

export const failedDeliveryRoutes = [
  {
    path: 'failed-deliveries',
    name: 'failed-deliveries',
    component: () => import('@/modules/failed-deliveries/pages/FailedDeliveriesPage.vue'),
    meta: inFailed('deliveries.view', 'Failed deliveries'),
  },
  {
    path: 'failed-deliveries/new',
    name: 'failed-delivery-record',
    component: () => import('@/modules/failed-deliveries/pages/RecordFailurePage.vue'),
    meta: inFailed('deliveries.edit', 'Record failed delivery'),
  },
  {
    path: 'failed-deliveries/:id',
    name: 'failed-delivery',
    component: () => import('@/modules/failed-deliveries/pages/FailurePage.vue'),
    props: true,
    meta: inFailed('deliveries.view', 'Failed delivery'),
  },
  {
    path: 'failed-deliveries/:id/reschedule',
    name: 'failed-delivery-reschedule',
    component: () => import('@/modules/failed-deliveries/pages/ReschedulePage.vue'),
    props: true,
    meta: inFailed('deliveries.assign', 'Reschedule delivery'),
  },
];
