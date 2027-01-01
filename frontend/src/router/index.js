import { createRouter, createWebHistory } from 'vue-router';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AuthenticationLayout from '@/layouts/AuthenticationLayout.vue';
import { usePageTitle } from '@/composables/usePageTitle';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { useFlashStore } from '@/stores/flash';
import { localRedirect } from '@/utils/localRedirect';
import { activityLogRoutes } from '@/modules/activity-logs/routes';
import { deliveryRoutes } from '@/modules/deliveries/routes';
import { deliveryHistoryRoutes } from '@/modules/delivery-history/routes';
import { deliveryListRoutes } from '@/modules/delivery-lists/routes';
import { failedDeliveryRoutes } from '@/modules/failed-deliveries/routes';
import { gpRequestRoutes } from '@/modules/gp-requests/routes';
import { inventoryRoutes } from '@/modules/inventory/routes';
import { medicineRoutes } from '@/modules/medicines/routes';
import { orderRoutes } from '@/modules/orders/routes';
import { packageRoutes } from '@/modules/packages/routes';
import { patientRoutes } from '@/modules/patients/routes';
import { reminderRoutes } from '@/modules/reminders/routes';
import { returnRoutes } from '@/modules/returns/routes';
import { riderRoutes } from '@/modules/riders/routes';
import { scheduleRoutes } from '@/modules/schedule/routes';
import { settingsRoutes } from '@/modules/settings/routes';
import { userRoutes } from '@/modules/users/routes';
import { setAccessDeniedHandler, setSessionEndedHandler } from '@/services/api';

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: (to, from, savedPosition) => savedPosition || { top: 0 },
  routes: [
    {
      path: '/auth',
      component: AuthenticationLayout,
      redirect: { name: 'login' },
      children: [
        {
          path: 'login',
          name: 'login',
          component: () => import('@/modules/authentication/pages/LoginPage.vue'),
          meta: { title: 'Log in', guest: true },
        },
        {
          path: 'forgot-password',
          name: 'forgot-password',
          component: () => import('@/modules/authentication/pages/ForgotPasswordPage.vue'),
          meta: { title: 'Forgot password' },
        },
        {
          path: 'reset-link-sent',
          name: 'reset-link-sent',
          component: () => import('@/modules/authentication/pages/ResetLinkSentPage.vue'),
          meta: { title: 'Check your email' },
          // The email is kept in memory, not in the address, so a reload starts again.
          beforeEnter: () => (useAuthStore().resetEmail ? true : { name: 'forgot-password' }),
        },
        {
          path: 'reset-password',
          name: 'reset-password',
          component: () => import('@/modules/authentication/pages/ResetPasswordPage.vue'),
          meta: { title: 'Create new password' },
        },
        {
          path: 'invite',
          name: 'invite',
          component: () => import('@/modules/authentication/pages/ResetPasswordPage.vue'),
          props: { isInvite: true },
          meta: { title: 'Choose your password' },
        },
        {
          path: 'password-updated',
          name: 'password-updated',
          component: () => import('@/modules/authentication/pages/PasswordUpdatedPage.vue'),
          meta: { title: 'Password updated' },
        },
      ],
    },
    {
      path: '/',
      component: AdminLayout,
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'dashboard',
          component: () => import('@/pages/DashboardPage.vue'),
          meta: { title: 'Dashboard' },
        },
        {
          path: 'my-account',
          name: 'my-account',
          component: () => import('@/modules/authentication/pages/MyAccountPage.vue'),
          meta: { title: 'My account' },
        },
        ...patientRoutes,
        ...reminderRoutes,
        ...gpRequestRoutes,
        ...orderRoutes,
        ...deliveryRoutes,
        ...packageRoutes,
        ...deliveryListRoutes,
        ...scheduleRoutes,
        ...failedDeliveryRoutes,
        ...returnRoutes,
        ...deliveryHistoryRoutes,
        ...riderRoutes,
        ...inventoryRoutes,
        ...medicineRoutes,
        ...userRoutes,
        ...settingsRoutes,
        ...activityLogRoutes,
        {
          path: ':pathMatch(.*)*',
          name: 'not-found',
          component: () => import('@/pages/NotFoundPage.vue'),
          meta: { title: 'Page not found' },
        },
      ],
    },
  ],
});

router.beforeEach(async (to) => {
  const authStore = useAuthStore();

  if (to.meta.requiresAuth || to.meta.guest) await authStore.initialize();

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } };
  }

  if (to.meta.guest && authStore.isAuthenticated) {
    return localRedirect(to);
  }

  return true;
});

router.afterEach((to, from) => {
  usePageTitle(to.meta.title);
  if (to.path !== from.path) useFlashStore().pageChanged();
});

setSessionEndedHandler(() => {
  useAuthStore().endSession();

  const current = router.currentRoute.value;
  if (current.meta.requiresAuth) {
    router.push({ name: 'login', query: { redirect: current.fullPath } });
  }
});

// The role or its permissions changed since the page was loaded: show the right menu.
setAccessDeniedHandler(() => useAuthStore().refresh());

export default router;
