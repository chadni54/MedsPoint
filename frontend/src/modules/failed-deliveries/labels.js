import { formatDateTime } from '@/utils/format';

export const TABS = { '': 'All', needs_review: 'Needs review', rescheduled: 'Rescheduled', returning: 'Returning' };
// "Returned" is only on the page of an attempt: the list leaves it out.
export const STATUSES = { needs_review: 'Needs review', rescheduled: 'Rescheduled', returning: 'Returning', returned: 'Returned' };
export const REASONS = {
  no_one_home: 'No one home',
  address_not_found: 'Address not found',
  patient_moved: 'Patient moved',
  refused: 'Refused',
  other: 'Other',
};

export const canReschedule = ({ status }) => ['needs_review', 'returned'].includes(status);

/** "22/12/2026 at 10:20" */
export const dayAndTime = (time) => formatDateTime(time).replace(' ', ' at ');
