import { formatDate } from '@/utils/format';

export const TABS = { '': 'Stock levels', low: 'Low stock', forecast: 'Forecast', orders: 'Order list' };
/** The days of the Forecast tab. The API has the same list. */
export const FORECAST_DAYS = [7, 15, 30];

export const STATUSES = { low: 'Low stock', in_stock: 'In stock', no_stock: 'No stock', no_pack_size: 'No pack size' };
export const STATUS_FILTERS = { ...STATUSES, expired: 'Expired stock', expiring_soon: 'Expiring soon' };

export const KINDS = {
  opening: 'Opening stock',
  stock_in: 'Stock in',
  stock_out: 'Stock out',
  dispensed: 'Used for orders',
  adjustment: 'Correction',
  batch_corrected: 'Batch corrected',
};
export const OUT_REASONS = { expired: 'Expired', damaged: 'Damaged', returned_to_supplier: 'Returned to supplier', other: 'Other' };
export const CORRECTION_REASONS = { count: 'Stock count', entry_mistake: 'Entry mistake', other: 'Other' };
export const REASONS = { ...OUT_REASONS, ...CORRECTION_REASONS };

export const batchName = (batch) => batch.batch_number || 'No batch number';
export const expiry = (batch) => (batch.expires_on ? formatDate(batch.expires_on) : 'No expiry date');

/** "1 box", "195 boxes" */
export const boxes = (count) => `${count} ${count === 1 ? 'box' : 'boxes'}`;
export const toOrder = (demand) => (demand.to_order === 0 ? 'None' : boxes(demand.to_order));

/** Stock is kept in tablets: "119 boxes + 26 tablets". Without a pack size there are no boxes. */
export function inBoxes(quantity, { box_size: size, unit }) {
  if (!size) return `${quantity} ${unit}`;
  const loose = quantity % size;
  return boxes(Math.floor(quantity / size)) + (loose ? ` + ${loose} ${unit}` : '');
}

/** "+ 100 boxes", or "− 30 tablets" when it is not a number of whole boxes. */
export function changeText(change, medicine) {
  const size = Math.abs(change);
  const text = medicine.box_size && size % medicine.box_size ? `${size} ${medicine.unit}` : inBoxes(size, medicine);
  return `${change < 0 ? '−' : '+'} ${text}`;
}

const packOf = ({ pack_size: size }) => (size ? `pack of ${size}` : 'no pack size');

/** "MD-3001 · Atorvastatin 20 mg tablets · tablets · pack of 28" */
export const detailsOf = (medicine) => [medicine.product_code, medicine.product_name, medicine.unit, packOf(medicine)].filter(Boolean).join(' · ');

/** In a list, only for products that share their name and strength. */
export const productOf = (medicine) => (medicine.is_shared ? [medicine.product_name || medicine.unit, packOf(medicine)].join(', ') : '');
