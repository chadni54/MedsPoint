const inSettings = (title) => ({ section: 'settings', permission: 'settings.manage', title });

export const settingsRoutes = [
  { path: 'settings', name: 'settings', redirect: { name: 'gp-surgeries' } },
  { path: 'settings/gp-surgeries', name: 'gp-surgeries', component: () => import('@/modules/settings/pages/GpSurgeriesPage.vue'), meta: inSettings('Settings') },
  { path: 'settings/gp-surgeries/new', name: 'gp-surgery-add', component: () => import('@/modules/settings/pages/AddGpSurgeryPage.vue'), meta: inSettings('Add GP surgery') },
  { path: 'settings/gp-surgeries/:id/edit', name: 'gp-surgery-edit', component: () => import('@/modules/settings/pages/EditGpSurgeryPage.vue'), props: true, meta: inSettings('Edit GP surgery') },
  { path: 'settings/messages', name: 'message-settings', component: () => import('@/modules/settings/pages/MessageSettingsPage.vue'), meta: inSettings('Messages to patients') },
];
