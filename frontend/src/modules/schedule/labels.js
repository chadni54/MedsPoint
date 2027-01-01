/** "0" or "6 · 09:00–18:00" */
export const dayText = ({ count, from, to }) => (count && from ? `${count} · ${from}–${to}` : String(count));
export const deliveriesText = (count) => `${count} ${count === 1 ? 'delivery' : 'deliveries'}`;

/** An inactive rider is only shown on a day when they have deliveries. */
export const availabilityOf = (rider) => (rider.status === 'inactive' ? 'Inactive' : rider.is_available ? 'Available' : 'Not available');
export const canGetDeliveries = (rider) => rider.status === 'active' && rider.is_available;
