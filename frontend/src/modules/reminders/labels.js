import { formatDate } from '@/utils/format';

export const TABS = { today: 'Today', upcoming: 'Upcoming', no_reply: 'No reply', confirmed: 'Confirmed' };
export const STATUSES = {
  waiting_delivery: 'Starts after delivery',
  scheduled: 'Scheduled',
  sent: 'Email sent',
  failed: 'Email failed',
  no_reply: 'No reply',
  confirmed: 'Confirmed',
  closed: 'Closed',
};
export const CLOSE_REASONS = {
  not_needed: 'The patient does not need it now',
  medicine_changed: 'The medicine has changed',
  already_ordered: 'Already ordered',
  patient_inactive: 'The patient is inactive',
  removed: 'Removed by staff',
};
export const COUNT_FROM = {
  medicine_start: { label: 'Medicine start date', hint: 'The date on the prescription' },
  delivery: { label: 'Delivery date', hint: 'The day the patient got the medicine' },
};
export const REPLY_CHANNELS = { phone: 'Phone', email: 'Email', in_person: 'In person' };
export const RESULTS = { queued: 'Sending', sent: 'Sent', delivered: 'Delivered', failed: 'Email failed', stopped: 'Not sent' };

/** Nothing was sent, and sending again does not help: staff call the patient. */
const NOT_SENT = { no_email: 'No email', no_reminders: 'No reminders', switched_off: 'Emails are off', medicine_ended: 'Medicine ended' };
export const FAILURES = {
  no_email: 'This patient has no email address. Add one, or call the patient.',
  no_reminders: 'This patient asked for no reminders. Call the patient.',
  switched_off: 'Reminder emails are switched off in Settings. Call the patient.',
  medicine_ended: 'The medicine ended before the message could go. Call the patient.',
  address_refused: 'The mail server refused this address.',
  server_unavailable: 'The mail server could not be used.',
  not_set_up: 'The mailbox for reminders is not set up.',
  result_unknown: 'Sending stopped halfway, so the patient may have the email.',
  timed_out: 'The email was not sent in time.',
};

export const wasNotSent = ({ status, failure_reason: reason }) => status === 'failed' && reason in NOT_SENT;
export const statusLabel = (reminder) => (wasNotSent(reminder) ? NOT_SENT[reminder.failure_reason] : STATUSES[reminder.status]);
export const canRecordReply = ({ status }) => ['sent', 'failed', 'no_reply'].includes(status);
export const isOpen = ({ status }) => !['confirmed', 'closed'].includes(status);
export const hasNextStep = ({ gp_request: gpRequest, next_order: order }) => Boolean(gpRequest || order);

export const medicineSummary = ({ medicines }) => (medicines.length > 1 ? `${medicines[0]}, +${medicines.length - 1} more` : medicines[0]);
export const countDays = (days) => (days === 1 ? '1 day' : `${days} days`);
export const daysLeft = (days) => (days < 0 ? 'Ended' : countDays(days));
export const dateAndTime = ({ send_date: date, send_time: time }) => `${formatDate(date)} ${time}`;

const ORDINALS = ['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth'];
export const reminderName = (index) => `${ORDINALS[index] ?? `${index + 1}th`} reminder`;

/** The fixed order of the ways to order, as in the message. */
export const ORDER_WAYS = {
  show_website: 'Website',
  show_bewell: 'BeWell app',
  show_gp: 'GP surgery or clinic',
  show_staff: 'Pharmacy staff',
};

/** What staff see after a reply was saved. */
export const AFTER_REPLY = {
  needs_medicine: 'Next step: create the GP request.',
  not_needed: 'The reminder is closed, and no request is created.',
  medicine_changed: 'The reminder is closed. Ask the patient to contact the GP.',
};

export const gpRequestFrom = ({ id, patient }) => ({ name: 'gp-request-add', params: { patientId: patient.id }, query: { reminder: id } });
