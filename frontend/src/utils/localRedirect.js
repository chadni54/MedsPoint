/** Returns the ?redirect= path if it stays inside this site, otherwise the Dashboard. */
export function localRedirect(route) {
  const target = route.query.redirect;
  return typeof target === 'string' && /^\/(?![/\\])/.test(target) ? target : { name: 'dashboard' };
}
