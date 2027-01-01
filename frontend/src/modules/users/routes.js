const inUsers = (permission, title) => ({ section: 'users', permission, title });

export const userRoutes = [
  { path: 'users', name: 'users', component: () => import('@/modules/users/pages/UsersPage.vue'), meta: inUsers('users.manage', 'Users and roles') },
  { path: 'users/new', name: 'user-add', component: () => import('@/modules/users/pages/AddUserPage.vue'), meta: inUsers('users.manage', 'Add user') },
  { path: 'users/roles', name: 'roles', component: () => import('@/modules/users/pages/RolesPage.vue'), meta: inUsers('permissions.manage', 'Roles and permissions') },
  { path: 'users/roles/:code', name: 'role', component: () => import('@/modules/users/pages/RolePage.vue'), props: true, meta: inUsers('permissions.manage', 'Edit role') },
  { path: 'users/:id', name: 'user', component: () => import('@/modules/users/pages/UserPage.vue'), props: true, meta: inUsers('users.manage', 'User') },
  { path: 'users/:id/edit', name: 'user-edit', component: () => import('@/modules/users/pages/EditUserPage.vue'), props: true, meta: inUsers('users.manage', 'Edit user') },
];
