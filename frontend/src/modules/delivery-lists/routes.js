const inLists = (permission, title) => ({ section: 'delivery-lists', permission, title });

export const deliveryListRoutes = [
  {
    path: 'delivery-lists',
    name: 'delivery-lists',
    component: () => import('@/modules/delivery-lists/pages/DeliveryListsPage.vue'),
    meta: inLists('deliveries.view', 'Delivery lists'),
  },
  {
    path: 'delivery-lists/new',
    name: 'delivery-list-add',
    component: () => import('@/modules/delivery-lists/pages/CreateListPage.vue'),
    meta: inLists('deliveries.assign', 'Create delivery list'),
  },
  {
    path: 'delivery-lists/:id',
    name: 'delivery-list',
    component: () => import('@/modules/delivery-lists/pages/ListPage.vue'),
    props: true,
    meta: inLists('deliveries.view', 'Delivery list'),
  },
];
