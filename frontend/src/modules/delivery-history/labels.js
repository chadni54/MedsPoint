import { REASONS } from '@/modules/failed-deliveries/labels';
import { formatDate, formatDateTime } from '@/utils/format';

const LINES = {
  received: 'Order received',
  packed: 'Packed',
  scheduled: 'Scheduled',
  rider_assigned: 'Rider assigned',
  reassigned: 'Moved to another rider',
  rider_cancelled: 'Cancelled by the rider',
  unassigned: 'Date changed',
  out_for_delivery: 'Out for delivery',
  failed: 'Failed',
  rescheduled: 'Rescheduled',
  return_started: 'Returning to pharmacy',
  brought_back: 'Brought back',
  returned: 'Returned to pharmacy',
  delivered: 'Delivered',
  delivered_to_neighbour: 'Delivered to neighbour',
  cancelled: 'Cancelled',
};
const PROBLEMS = ['rider_cancelled', 'failed', 'cancelled'];

/** One line of the status history as a step of ProgressSteps. */
export const stepOf = (line) => ({
  title: LINES[line.kind] ?? line.kind,
  state: PROBLEMS.includes(line.kind) ? 'failed' : 'done',
  text: [
    formatDateTime(line.at),
    line.person,
    REASONS[line.reason],
    line.for_date && `for ${formatDate(line.for_date)}`,
    line.new_rider && `new rider ${line.new_rider}`,
    line.door && `no. ${line.door}`,
    line.recorded_by && `recorded by ${line.recorded_by}`,
  ]
    .filter(Boolean)
    .join(' · '),
  note: line.comment,
});
