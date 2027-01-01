export const LIST_TABS = { '': 'All', normal: 'Normal', same_day: 'Same day' };
export const LIST_STATUSES = {
  scheduled: 'Scheduled',
  rider_assigned: 'Rider assigned',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
};

/** One or two names, or "3 riders". */
export function ridersText(riders) {
  if (!riders.length) return 'Not assigned';
  return riders.length > 2 ? `${riders.length} riders` : riders.map(({ full_name: name }) => name).join(', ');
}
