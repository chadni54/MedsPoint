import { formatDate, formatDateTime, formatDayOf } from '@/utils/format';

export const STATUSES = {
  scheduled: 'Scheduled',
  rider_assigned: 'Rider assigned',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
  delivered_to_neighbour: 'Delivered to neighbour',
  failed: 'Failed',
  returned: 'Returned to pharmacy',
  cancelled: 'Cancelled',
};
export const TABS = {
  '': 'All',
  scheduled: 'Scheduled',
  rider_assigned: 'Rider assigned',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
  failed: 'Failed',
};
export const TYPES = { normal: 'Normal', same_day: 'Same day' };
export const TYPE_HINTS = { normal: '3 to 4 days', same_day: 'Delivered today' };
export const PERIODS = { today: 'Today', tomorrow: 'Tomorrow', week: 'Next 7 days', passed: 'Date passed' };
export const EVENTS = { created: 'Created', edited: 'Edited', cancelled: 'Cancelled' };
export const FIELDS = {
  delivery_type: 'delivery type',
  delivery_date: 'delivery date',
  neighbour_name: 'neighbour name',
  neighbour_door: 'neighbour door number',
  note: 'note',
  address: 'address',
  postcode: 'postcode',
};

// The one that is furthest comes last.
const OPEN = ['scheduled', 'rider_assigned', 'out_for_delivery'];
export const isOpen = ({ status }) => OPEN.includes(status);

/** DEL-31: the delivery that is furthest along, then the one with the earliest date. */
export const mostUrgent = (deliveries) =>
  [...deliveries].sort((a, b) => OPEN.indexOf(b.status) - OPEN.indexOf(a.status) || a.delivery_date.localeCompare(b.delivery_date))[0] ?? null;

// The modules for riders are not built yet, so nobody can be assigned.
export const riderOf = (delivery) => (delivery.status === 'cancelled' ? '—' : 'Not assigned');

const isToday = (time) => formatDayOf(time) === formatDayOf(new Date());
const clock = (time) => formatDateTime(time).split(' ')[1];

/** "Today, 10:42" or "22/12/2026 10:42" */
export const lastUpdated = (time) => (isToday(time) ? `Today, ${clock(time)}` : formatDateTime(time));
/** "since 10:42" or "since 22/12/2026 10:42" */
export const since = (time) => `since ${isToday(time) ? clock(time) : formatDateTime(time)}`;

/** The steps of the Progress card (screen 79). The modules for riders add the times and the rider. */
export function progressOf({ status, status_changed_at: changedAt, order, package: pack, delivery_date: date, created_by: creator, next_reminder_on: reminder }) {
  const reached = { rider_assigned: 1, out_for_delivery: 2, delivered: 3, delivered_to_neighbour: 3, failed: 3, returned: 3 }[status] ?? 0;
  const step = (number, title, text) => (reached >= number ? { title, state: 'done', text: reached === number ? formatDateTime(changedAt) : '' } : { title, state: 'open', text });
  const begin = [
    { title: 'Order received', state: 'done', text: [formatDateTime(order.entered_at), order.entered_by].filter(Boolean).join(' · ') },
    ...(pack ? [{ title: 'Packed', state: 'done', text: `${formatDateTime(pack.ready_at)} · barcode attached` }] : []),
    { title: 'Scheduled', state: 'done', text: `For ${formatDate(date)} · ${creator}` },
  ];
  if (status === 'cancelled') return [...begin, { title: 'Cancelled', state: 'failed', text: formatDateTime(changedAt) }];

  return [
    ...begin,
    step(1, 'Rider assigned', 'Waiting for a rider'),
    step(2, 'Out for delivery', 'The rider scans the package'),
    ['failed', 'returned'].includes(status)
      ? { title: STATUSES[status], state: 'failed', text: formatDateTime(changedAt) }
      : step(3, status === 'delivered_to_neighbour' ? STATUSES[status] : 'Delivered', reminder ? `The next reminder is on ${formatDate(reminder)}` : ''),
  ];
}
