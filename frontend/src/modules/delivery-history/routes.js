const inHistory = (title) => ({ section: 'delivery-history', permission: 'deliveries.view', title });

export const deliveryHistoryRoutes = [
  {
    path: 'delivery-history',
    name: 'delivery-history',
    component: () => import('@/modules/delivery-history/pages/DeliveryHistoryPage.vue'),
    meta: inHistory('Delivery history'),
  },
  {
    path: 'delivery-history/:id',
    name: 'delivery-history-details',
    component: () => import('@/modules/delivery-history/pages/HistoryDetailsPage.vue'),
    props: true,
    meta: inHistory('Delivery history'),
  },
];
