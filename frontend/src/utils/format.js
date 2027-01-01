/** "9990000018" as "999 000 0018". A masked number keeps its stars. */
export function formatNhsNumber(value) {
  return value.replace(/^(.{3})(.{3})(.{4})$/, '$1 $2 $3');
}

/** "+447700900123" as "07700 900123". */
export function formatMobile(value) {
  return value.replace(/^\+44(\d{4})(\d{6})$/, '0$1 $2');
}

/** Today in the UK as "2027-03-15", wherever the computer is. */
export const ukToday = () => formatDayOf(new Date()).split('/').reverse().join('-');

/** "2027-02-28" and 1 give "2027-03-01". */
export function addDays(date, days) {
  const moved = new Date(`${date}T00:00:00Z`);
  moved.setUTCDate(moved.getUTCDate() + days);
  return moved.toISOString().slice(0, 10);
}

/** "2027-03-15" as "15/03/2027". It has no time, so no time zone may move it. */
export function formatDate(value) {
  return value.split('-').reverse().join('/');
}

function formatInUk(value, options) {
  return new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/London', ...options }).format(new Date(value));
}

const DAY = { day: '2-digit', month: '2-digit', year: 'numeric' };

export const formatDayOf = (value) => formatInUk(value, DAY);
export const formatDateTime = (value) =>
  formatInUk(value, { ...DAY, hour: '2-digit', minute: '2-digit' }).replace(',', '');
