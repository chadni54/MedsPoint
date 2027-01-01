import axios from 'axios';

const baseURL = import.meta.env.VITE_API_BASE_URL || '';

// The session is an HttpOnly cookie. Axios copies the XSRF-TOKEN cookie into a header.
const api = axios.create({
  baseURL: `${baseURL}/api/v1`,
  headers: { Accept: 'application/json' },
  withCredentials: true,
  withXSRFToken: true,
});

const CSRF_MISMATCH = 419;
let onSessionEnded = null;
let onAccessDenied = null;

/** Called when the API says that nobody is signed in any more. */
export function setSessionEndedHandler(handler) {
  onSessionEnded = handler;
}

/** Called when the API refuses something that this person may not do (any more). */
export function setAccessDeniedHandler(handler) {
  onAccessDenied = handler;
}

function hasCsrfCookie() {
  return document.cookie.split('; ').some((cookie) => cookie.startsWith('XSRF-TOKEN='));
}

function fetchCsrfCookie() {
  return axios.get(`${baseURL}/sanctum/csrf-cookie`, { withCredentials: true });
}

/** A file download gets its error as a file too. */
async function readBody(data) {
  if (!(data instanceof Blob)) return data;

  try {
    return JSON.parse(await data.text());
  } catch {
    return null;
  }
}

api.interceptors.request.use(async (config) => {
  if (config.method !== 'get' && !hasCsrfCookie()) await fetchCsrfCookie();
  return config;
});

// Failed requests reject with the API error body ({ success, message, code, errors })
// plus the HTTP status, which is undefined when the server was not reached.
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    // Already converted below, for a request that was sent a second time.
    if (error.success === false) return Promise.reject(error);

    const status = error.response?.status;
    const body = await readBody(error.response?.data);

    // The CSRF token is old: get a new one and send the request once more.
    if (status === CSRF_MISMATCH && !error.config.csrfRetried) {
      await fetchCsrfCookie();
      return api.request({ ...error.config, csrfRetried: true });
    }

    // Wrong sign in details are a 401 too, with another code.
    if (body?.code === 'UNAUTHENTICATED') onSessionEnded?.();
    if (status === 403) onAccessDenied?.();

    return Promise.reject({
      success: false,
      message: status ? 'Unexpected Error' : 'Cannot reach the server.',
      ...(body && typeof body === 'object' ? body : {}),
      status,
    });
  },
);

export default api;
