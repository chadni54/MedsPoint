import { formatDate } from '@/utils/format';

export const TABS = { '': 'All', attention: 'Needs attention', expiring_soon: 'Expiring soon', expired: 'Expired' };
export const TAB_COUNTS = { '': 'all', attention: 'attention', expiring_soon: 'expiring_soon', expired: 'expired' };
export const STATES = {
  out_of_stock: 'Out of stock',
  below_minimum: 'Below minimum',
  reorder: 'Time to reorder',
  runs_out_soon: 'Runs out soon',
  levels_not_set: 'Levels not set',
  in_stock: 'In stock',
};
export const KINDS = {
  opening: 'Opening stock',
  stock_in: 'Stock in',
  dispensed: 'Dispensed',
  stock_out: 'Stock out',
  adjustment: 'Adjustment',
  batch_corrected: 'Batch corrected',
};
export const OUT_REASONS = { expired: 'Expired', damaged: 'Damaged', returned_to_supplier: 'Returned to supplier', other: 'Other' };
export const ADJUST_REASONS = { count: 'Stock count', entry_mistake: 'Entry mistake', other: 'Other' };
export const REASONS = { ...OUT_REASONS, ...ADJUST_REASONS };

export const batchName = (batch) => batch.batch_number || 'No batch number';
export const expiry = (batch) => (batch.expires_on ? formatDate(batch.expires_on) : 'No expiry date');
export const signed = (number) => (number > 0 ? `+${number}` : `${number}`.replace('-', '−'));
export const days = (count) => (count === 1 ? '1 day' : `${count} days`);

/** "about 11/01/2027, 10 days" */
export function runsOut({ forecast }) {
  if (forecast.days_left === null) return '—';
  return forecast.runs_out_on ? `about ${formatDate(forecast.runs_out_on)}, ${days(forecast.days_left)}` : 'in more than 10 years';
}

/** "220 tablets (8 packs)". A part of a pack cannot be ordered. */
export function suggestion({ forecast, unit, pack_size: packSize }) {
  const quantity = forecast.suggested_quantity;
  if (quantity === null) return '—';
  if (quantity === 0) return 'Nothing now';
  if (!packSize || packSize === 1) return `${quantity} ${unit}`;

  const packs = Math.ceil(quantity / packSize);
  return `${quantity} ${unit} (${packs} ${packs === 1 ? 'pack' : 'packs'} of ${packSize})`;
}

export function whyNoForecast({ forecast, state }) {
  if (forecast.missing_reason === 'not_enough_history') return 'Not enough history for a forecast yet.';
  if (forecast.missing_reason === 'no_usage') return state === 'out_of_stock' ? 'Not used lately.' : `Not used in the last ${days(forecast.history_days)}.`;
  return '';
}
