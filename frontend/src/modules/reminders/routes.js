const inReminders = (permission, title) => ({ section: 'reminders', permission, title });

export const reminderRoutes = [
  {
    path: 'reminders',
    name: 'reminders',
    component: () => import('@/modules/reminders/pages/ReminderListPage.vue'),
    meta: inReminders('reminders.view', 'Reminders'),
  },
  {
    path: 'reminders/settings',
    name: 'reminder-settings',
    component: () => import('@/modules/reminders/pages/ReminderSettingsPage.vue'),
    meta: inReminders('reminders.settings', 'Reminder settings'),
  },
  {
    // ?patient=<id> chooses the patient.
    path: 'reminders/new',
    name: 'reminder-add',
    component: () => import('@/modules/reminders/pages/AddReminderPage.vue'),
    meta: inReminders('reminders.edit', 'Add reminder'),
  },
  {
    path: 'reminders/:id',
    name: 'reminder',
    component: () => import('@/modules/reminders/pages/ReminderPage.vue'),
    props: true,
    meta: inReminders('reminders.view', 'Reminder'),
  },
  {
    path: 'reminders/:id/edit',
    name: 'reminder-edit',
    component: () => import('@/modules/reminders/pages/EditReminderPage.vue'),
    props: true,
    meta: inReminders('reminders.edit', 'Change reminder'),
  },
];
