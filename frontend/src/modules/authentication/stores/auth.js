import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { setAuthToken } from '@/services/api';
import { authService } from '@/modules/authentication/services/authService';

const TOKEN_KEY = 'medspoint_access_token';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null);
  const token = ref(localStorage.getItem(TOKEN_KEY));
  const isAuthenticated = computed(() => Boolean(user.value));
  let initializing = null;

  setAuthToken(token.value);

  function setSession(data) {
    user.value = data.user;
    token.value = data.token;
    localStorage.setItem(TOKEN_KEY, data.token);
    setAuthToken(data.token);
  }

  function clearSession() {
    user.value = null;
    token.value = null;
    localStorage.removeItem(TOKEN_KEY);
    setAuthToken(null);
  }

  async function restore() {
    if (!token.value) return;

    try {
      const { data } = await authService.me();
      user.value = data.data.user;
    } catch (error) {
      // Keep the token on network or server errors: it may still be valid.
      if (error.status === 401) clearSession();
    }
  }

  /** Restores the signed-in user once per page load. */
  function initialize() {
    initializing ??= restore();
    return initializing;
  }

  async function register(payload) {
    const { data } = await authService.register(payload);
    setSession(data.data);
  }

  async function login(payload) {
    const { data } = await authService.login(payload);
    setSession(data.data);
  }

  async function logout() {
    try {
      await authService.logout();
    } finally {
      clearSession();
    }
  }

  return { user, isAuthenticated, initialize, register, login, logout, clearSession };
});
