import { REASONS, dayAndTime } from '@/modules/failed-deliveries/labels';

export const TABS = { '': 'All', waiting: 'Waiting to confirm', returned: 'Returned' };
export const STATUSES = { waiting: 'Waiting', returned: 'Returned' };

/** Staff can confirm a package that the rider did not record. */
export function broughtBackText({ brought_back_at: time, status }) {
  if (time) return dayAndTime(time);
  return status === 'waiting' ? 'Not yet' : 'Not recorded by the rider';
}

/** What the rider wrote, or else why the delivery failed. */
export const riderCommentOf = ({ rider_comment: comment, reason }) => comment ?? REASONS[reason];
