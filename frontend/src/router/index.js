import { createRouter, createWebHistory } from 'vue-router';
import PublicLayout from '@/layouts/PublicLayout.vue';
import AuthenticationLayout from '@/layouts/AuthenticationLayout.vue';
import { usePageTitle } from '@/composables/usePageTitle';
import { useAuthStore } from '@/modules/authentication/stores/auth';
import { setSessionExpiredHandler } from '@/services/api';

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: (to, from, savedPosition) => savedPosition || { top: 0 },
  routes: [
    {
      path: '/auth',
      component: AuthenticationLayout,
      meta: { guest: true },
      redirect: { name: 'login' },
      children: [
        {
          path: 'login',
          name: 'login',
          component: () => import('@/modules/authentication/pages/LoginPage.vue'),
          meta: { title: 'Log in' },
        },
        {
          path: 'register',
          name: 'register',
          component: () => import('@/modules/authentication/pages/RegisterPage.vue'),
          meta: { title: 'Register' },
        },
      ],
    },
    {
      path: '/',
      component: PublicLayout,
      children: [
        { path: '', name: 'home', component: () => import('@/pages/HomePage.vue') },
        {
          path: 'account',
          name: 'account',
          component: () => import('@/pages/AccountPage.vue'),
          meta: { title: 'My account', requiresAuth: true },
        },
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
  await authStore.initialize();

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } };
  }

  if (to.meta.guest && authStore.isAuthenticated) {
    return { name: 'account' };
  }

  return true;
});

router.afterEach((to) => usePageTitle(to.meta.title));

setSessionExpiredHandler(() => {
  useAuthStore().clearSession();

  const current = router.currentRoute.value;
  if (current.meta.requiresAuth) {
    router.push({ name: 'login', query: { redirect: current.fullPath } });
  }
});

export default router;
