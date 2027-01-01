const inLogs = (title) => ({ section: 'activity-logs', permission: 'activity_logs.view', title });

export const activityLogRoutes = [
  { path: 'activity-logs', name: 'activity-logs', component: () => import('@/modules/activity-logs/pages/ActivityLogsPage.vue'), meta: inLogs('Activity logs') },
  { path: 'activity-logs/:id(\\d+)', name: 'activity-log', component: () => import('@/modules/activity-logs/pages/ActivityLogPage.vue'), props: true, meta: inLogs('Activity') },
];
