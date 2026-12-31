import axios from 'axios';

const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_BASE_URL || ''}/api/v1`,
  headers: { Accept: 'application/json' },
});

let onSessionExpired = null;

export function setAuthToken(token) {
  if (token) {
    api.defaults.headers.common.Authorization = `Bearer ${token}`;
  } else {
    delete api.defaults.headers.common.Authorization;
  }
}

/** Called when the API says the current token is no longer valid. */
export function setSessionExpiredHandler(handler) {
  onSessionExpired = handler;
}

// Failed requests reject with the API error body ({ success, message, errors })
// plus the HTTP status, which is undefined when the server was not reached.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status;
    const body = error.response?.data;

    if (status === 401) {
      onSessionExpired?.();
    }

    return Promise.reject({
      success: false,
      message: status ? 'Unexpected Error' : 'Cannot reach the server.',
      ...(body && typeof body === 'object' ? body : {}),
      status,
    });
  },
);

export default api;
