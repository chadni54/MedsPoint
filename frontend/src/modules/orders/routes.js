const inOrders = (permission, title) => ({ section: 'orders', permission, title });

export const orderRoutes = [
  {
    path: 'orders',
    name: 'orders',
    component: () => import('@/modules/orders/pages/OrderListPage.vue'),
    meta: inOrders('orders.view', 'Orders'),
  },
  {
    // ?patient=<id> chooses the patient, and &gp_request=<id> the approved GP request.
    path: 'orders/new',
    name: 'order-add',
    component: () => import('@/modules/orders/pages/EnterOrderPage.vue'),
    meta: inOrders('orders.edit', 'Enter prescription order'),
  },
  {
    path: 'orders/:id',
    name: 'order',
    component: () => import('@/modules/orders/pages/OrderPage.vue'),
    props: true,
    meta: inOrders('orders.view', 'Order'),
  },
  {
    path: 'orders/:id/edit',
    name: 'order-edit',
    component: () => import('@/modules/orders/pages/EditOrderPage.vue'),
    props: true,
    meta: inOrders('orders.edit', 'Edit order'),
  },
];
