const inInventory = (permission, title) => ({ section: 'inventory', permission, title });

export const inventoryRoutes = [
  {
    // ?tab= and ?days= say what is open, so that the back button returns to it.
    path: 'inventory',
    name: 'inventory',
    component: () => import('@/modules/inventory/pages/InventoryListPage.vue'),
    meta: inInventory('inventory.view', 'Inventory'),
  },
  {
    path: 'inventory/settings',
    name: 'inventory-settings',
    component: () => import('@/modules/inventory/pages/ForecastSettingsPage.vue'),
    meta: inInventory('inventory.adjust', 'Forecast settings'),
  },
  {
    path: 'inventory/:id',
    name: 'inventory-medicine',
    component: () => import('@/modules/inventory/pages/InventoryMedicinePage.vue'),
    props: true,
    meta: inInventory('inventory.view', 'Medicine stock'),
  },
  {
    path: 'inventory/:id/update',
    name: 'inventory-update',
    component: () => import('@/modules/inventory/pages/UpdateStockPage.vue'),
    props: true,
    meta: inInventory('inventory.edit', 'Update stock'),
  },
  {
    // The server asks for inventory.view too.
    path: 'inventory/:id/patients-due',
    name: 'inventory-patients-due',
    component: () => import('@/modules/inventory/pages/PatientsDuePage.vue'),
    props: true,
    meta: inInventory('patients.view', 'Patients due'),
  },
];
