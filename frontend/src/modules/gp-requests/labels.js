import { formatDate } from '@/utils/format';

export const STATUSES = {
  pending: 'Pending',
  email_failed: 'Email failed',
  sent: 'Sent',
  approved: 'Approved',
  partly_approved: 'Partly approved',
  rejected: 'Rejected',
};
export const SOURCES = { website: 'Website', bewell_app: 'BeWell app', pharmacy_staff: 'Pharmacy staff', reminder: 'Reminder reply' };
export const SEND_METHODS = { nhsmail: 'NHSmail', gp_portal: 'GP online portal' };
export const REPLY_CHANNELS = { ...SEND_METHODS, rxweb: 'RXWeb', phone: 'Phone' };
export const PERIODS = { 7: 'Last 7 days', 30: 'Last 30 days', 90: 'Last 90 days', 365: 'Last 12 months' };
export const FAILURES = {
  address_refused: 'The mail server refused this address.',
  server_unavailable: 'The mail server could not be used.',
  not_set_up: 'Email to GPs is not set up.',
  result_unknown: 'Sending stopped halfway, so the GP may have the email. Ask the GP surgery before you send again.',
  timed_out: 'The email was not sent in time.',
};

export const canStillBeSent = ({ status }) => ['pending', 'email_failed'].includes(status);
export const hasRejection = ({ status }) => ['rejected', 'partly_approved'].includes(status);
export const isDecided = ({ status }) => status === 'approved' || hasRejection({ status });

/** One order for each request, with only the approved medicines. */
export const canEnterOrder = ({ status, order }) => ['approved', 'partly_approved'].includes(status) && !order;
export const enterOrder = ({ id, patient }) => ({ name: 'order-add', query: { patient: patient.id, gp_request: id } });

export const gpName = (request) => request.gp?.full_name ?? request.gp_surgery.name;
export const medicineSummary = ({ first_medicine: first, item_count: count }) => (count > 1 ? `${first}, +${count - 1} more` : first);
export const daysWaiting = (days) => (days === 1 ? '1 day' : `${days} days`);
export const sentBy = (request) =>
  request.sent_on ? `${request.send_method === 'gp_portal' ? 'GP portal' : 'NHSmail'}, ${formatDate(request.sent_on)}` : '—';

/** Today in the UK as "YYYY-MM-DD", for date fields. */
export const todayInUk = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/London' }).format(new Date());
