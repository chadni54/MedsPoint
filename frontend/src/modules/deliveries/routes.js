const inDeliveries = (permission, title) => ({ section: 'deliveries', permission, title });

export const deliveryRoutes = [
  {
    path: 'deliveries',
    name: 'deliveries',
    component: () => import('@/modules/deliveries/pages/DeliveryListPage.vue'),
    meta: inDeliveries('deliveries.view', 'Delivery requests'),
  },
  {
    // ?patient=<id> chooses the patient, and &order=<id> the order. &package=<id> goes back to the package.
    path: 'deliveries/new',
    name: 'delivery-add',
    component: () => import('@/modules/deliveries/pages/AddDeliveryPage.vue'),
    meta: inDeliveries('deliveries.edit', 'Create delivery request'),
  },
  {
    path: 'deliveries/:id',
    name: 'delivery',
    component: () => import('@/modules/deliveries/pages/DeliveryPage.vue'),
    props: true,
    meta: inDeliveries('deliveries.view', 'Delivery request'),
  },
  {
    path: 'deliveries/:id/edit',
    name: 'delivery-edit',
    component: () => import('@/modules/deliveries/pages/EditDeliveryPage.vue'),
    props: true,
    meta: inDeliveries('deliveries.edit', 'Edit delivery request'),
  },
];
