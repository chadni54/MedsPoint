const inSchedule = (permission, title) => ({ section: 'schedule', permission, title });

export const scheduleRoutes = [
  {
    // ?date=2026-12-28 opens another day.
    path: 'schedule',
    name: 'schedule',
    component: () => import('@/modules/schedule/pages/SchedulePage.vue'),
    meta: inSchedule('deliveries.view', 'Schedule'),
  },
  {
    // ?list=<id> or ?delivery=<id>, and otherwise the deliveries that were selected in a table.
    path: 'schedule/assign',
    name: 'schedule-assign',
    component: () => import('@/modules/schedule/pages/AssignPage.vue'),
    meta: inSchedule('deliveries.assign', 'Assign rider'),
  },
  {
    path: 'schedule/reassign/:id',
    name: 'schedule-reassign',
    component: () => import('@/modules/schedule/pages/ReassignPage.vue'),
    props: true,
    meta: inSchedule('deliveries.assign', 'Reassign delivery'),
  },
];
