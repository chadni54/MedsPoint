const inInventory = (title) => ({ section: 'inventory', permission: 'inventory.view', title });

export const inventoryRoutes = [
  {
    path: 'inventory',
    name: 'inventory',
    component: () => import('@/modules/inventory/pages/InventoryListPage.vue'),
    meta: inInventory('Inventory'),
  },
  {
    path: 'inventory/:id',
    name: 'inventory-medicine',
    component: () => import('@/modules/inventory/pages/InventoryMedicinePage.vue'),
    props: true,
    meta: inInventory('Medicine stock'),
  },
];
