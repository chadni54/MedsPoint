import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { authService } from '@/modules/authentication/services/authService';

// Only remembers that somebody was signed in, to explain an ended session after a
// page reload. It is not a token and gives no access.
const SIGNED_IN_KEY = 'medspoint_signed_in';

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null);
  const sessionEnded = ref(false);
  const serverUnreachable = ref(false);
  const resetEmail = ref('');
  const isAuthenticated = computed(() => Boolean(user.value));
  let initializing = null;
  let refreshing = null;

  function setUser(value) {
    user.value = value;
    sessionEnded.value = false;
    localStorage.setItem(SIGNED_IN_KEY, '1');
  }

  function clear() {
    user.value = null;
    localStorage.removeItem(SIGNED_IN_KEY);
  }

  /** The API says nobody is signed in. Say so on Login only if somebody was. */
  function endSession() {
    if (user.value || localStorage.getItem(SIGNED_IN_KEY)) sessionEnded.value = true;
    clear();
  }

  async function restore() {
    serverUnreachable.value = false;
    try {
      const { data } = await authService.me();
      setUser(data.data.user);
    } catch (error) {
      // A network or server error says nothing about the session: ask again next time.
      if (error.status !== 401) {
        initializing = null;
        serverUnreachable.value = true;
      }
    }
  }

  /** Restores the signed-in user once per page load. */
  function initialize() {
    initializing ??= restore();
    return initializing;
  }

  /** Reads the user again, after somebody changed the role or its permissions. */
  function refresh() {
    refreshing ??= restore().finally(() => {
      refreshing = null;
    });
    return refreshing;
  }

  async function login(payload) {
    const { data } = await authService.login(payload);
    setUser(data.data.user);
    serverUnreachable.value = false;
  }

  async function logout() {
    try {
      await authService.logout();
    } catch (error) {
      // 401: the session had already ended, which is what was asked for.
      if (error.status !== 401) throw error;
    }
    clear();
    sessionEnded.value = false;
  }

  async function updateProfile(payload) {
    const { data } = await authService.updateProfile(payload);
    setUser(data.data.user);
  }

  async function requestResetLink(email) {
    await authService.requestResetLink(email);
    resetEmail.value = email;
  }

  /** Decides what to show. The server checks every request again. */
  function can(permission) {
    return user.value?.permissions.includes(permission) ?? false;
  }

  return {
    user,
    sessionEnded,
    serverUnreachable,
    resetEmail,
    isAuthenticated,
    initialize,
    refresh,
    login,
    logout,
    endSession,
    updateProfile,
    requestResetLink,
    can,
  };
});
