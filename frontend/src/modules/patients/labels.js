import { formatDate, formatMobile, formatNhsNumber } from '@/utils/format';

export const PRESCRIPTION_TYPES = { one_off: 'One-off', repeat: 'Repeat', erd: 'eRD' };
export const STATUSES = { active: 'Active', inactive: 'Inactive' };

const FIELDS = {
  nhs_number: 'NHS number',
  full_name: 'Patient name',
  mobile: 'Mobile number',
  email: 'Email',
  gp_surgery: 'GP surgery',
  gp: 'GP name',
  prescription_type: 'Prescription type',
  next_gp_review: 'Next GP review',
  rxweb_reference: 'RXWeb patient reference',
  delivery_note: 'Delivery note for the rider',
  reminders_allowed: 'Medicine reminders',
  address: 'Address',
  postcode: 'Postcode',
  address_label: 'Address label',
  delivery_address: 'Delivery address',
  primary_address: 'Primary address',
  status: 'Status',
  linked_record: 'Linked record',
  linked_to: 'Linked to',
};

const SOURCES = {
  edit_patient: 'Edit patient',
  add_address: 'Add address',
  edit_address: 'Edit address',
  remove_address: 'Remove address',
  change_status: 'Patient record',
  link_records: 'Link records',
  undo_link: 'Undo link',
  secure_link: 'Secure link',
};

const FORMATS = {
  nhs_number: formatNhsNumber,
  mobile: formatMobile,
  next_gp_review: formatDate,
  prescription_type: (value) => PRESCRIPTION_TYPES[value] ?? value,
};

export const changeField = ({ field, reference }) => `${FIELDS[field] ?? field}${reference ? ` (${reference})` : ''}`;
export const changeSource = ({ source }) => SOURCES[source] ?? source;
export const changeValue = (field, value) => (value === null ? '(empty)' : (FORMATS[field]?.(value) ?? value));

export const addressLine = ({ address, postcode }) => `${address}, ${postcode}`;

export const INACTIVE = 'This patient is inactive. Make the patient active first.';

/** Why this patient cannot have a GP request. Empty when they can. */
export function requestRefusal({ prescription_type: type, status }) {
  if (status !== 'active') return INACTIVE;
  return type === 'erd' ? 'No GP request is needed. The NHS releases each batch on schedule.' : '';
}
