import { PRESCRIPTION_TYPES } from '@/modules/patients/labels';

export const TABS = {
  '': 'All',
  to_dispense: 'To dispense',
  dispensing: 'Dispensing',
  packed: 'Packed',
  in_delivery: 'In delivery',
  delivered: 'Delivered',
};
export const STATUSES = {
  received: 'Order received',
  dispensing: 'Dispensing',
  packed: 'Packed',
  out_for_delivery: 'Out for delivery',
  delivered: 'Delivered',
  failed: 'Failed',
};
export const SOURCES = {
  new_from_gp: 'New from GP',
  nhs_app: 'NHS App',
  gp_surgery: 'GP surgery or clinic',
  gp_website: 'GP website',
  erd_batch: 'eRD batch',
  website: 'Website',
  bewell_app: 'BeWell app',
  pharmacy_staff: 'Pharmacy staff',
  reminder: 'Reminder reply',
};
export const ENTRY_WAYS = {
  new_from_gp: { label: 'New prescription from GP', hint: 'After a GP appointment', sources: ['new_from_gp'] },
  gp_repeat: {
    label: 'Repeat through NHS App or GP',
    hint: 'NHS App, GP surgery or clinic, or eRD',
    sources: ['nhs_app', 'gp_surgery', 'gp_website', 'erd_batch'],
  },
  medspoint_repeat: {
    label: 'Repeat through Medspoint',
    hint: 'Website, BeWell app or pharmacy staff',
    sources: ['website', 'bewell_app', 'pharmacy_staff', 'reminder'],
  },
};
export const PERIODS = { 7: 'Last 7 days', 30: 'Last 30 days', 90: 'Last 90 days', 365: 'Last 12 months' };

/** "Form" on the screens. The medicines list keeps the unit that a quantity counts. */
export const FORMS = {
  tablets: 'Tablet',
  capsules: 'Capsule',
  sachets: 'Sachet',
  inhalers: 'Inhaler',
  patches: 'Patch',
  suppositories: 'Suppository',
  injections: 'Injection',
  packs: 'Pack',
  ml: 'Liquid (ml)',
  g: 'By weight (g)',
};

export const medicineSummary = ({ items }) => (items.length > 1 ? `${items[0].label}, +${items.length - 1} more` : items[0].label);

/** One number when all medicines have the same, otherwise the range: "28 to 30". */
export function daysOfSupply({ items }) {
  const days = items.map((item) => item.days_of_supply);
  const [first, last] = [Math.min(...days), Math.max(...days)];
  return first === last ? `${first}` : `${first} to ${last}`;
}

export const typeAndSupply = (order) => `${PRESCRIPTION_TYPES[order.prescription_type]} · ${daysOfSupply(order)} days of supply`;

/** Where the order came from, as one line in the Prescription card. */
export function origin(order) {
  if (order.entry_way === 'new_from_gp') return 'New prescription from GP';

  if (order.entry_way === 'gp_repeat') return `Requested through ${SOURCES[order.source]}`;
  return order.source === 'bewell_app' ? 'From BeWell app' : `From ${SOURCES[order.source].toLowerCase()}`;
}

/** The start date is day 1. The server works it out again: this is only shown while typing. */
export function endsOn(startDate, days) {
  const start = new Date(`${startDate}T00:00:00Z`);
  const count = Number(days);
  if (Number.isNaN(start.getTime()) || !Number.isInteger(count) || count < 1 || count > 3660) return null;

  start.setUTCDate(start.getUTCDate() + count - 1);
  return start.toISOString().slice(0, 10);
}
