const inPackages = (permission, title) => ({ section: 'packages', permission, title });

export const packageRoutes = [
  {
    path: 'packages',
    name: 'packages',
    component: () => import('@/modules/packages/pages/PackageListPage.vue'),
    meta: inPackages('packages.view', 'Packages'),
  },
  {
    // ?from=order goes back to the order.
    path: 'packages/new/:orderId',
    name: 'package-add',
    component: () => import('@/modules/packages/pages/PackOrderPage.vue'),
    props: true,
    meta: inPackages('orders.dispense', 'Pack order'),
  },
  {
    path: 'packages/:id',
    name: 'package',
    component: () => import('@/modules/packages/pages/PackagePage.vue'),
    props: true,
    meta: inPackages('packages.view', 'Package'),
  },
];
