// The roles are fixed. Riders are added in Riders.
export const ROLES = { administrator: 'Administrator', pharmacy_staff: 'Pharmacy staff', dispatcher: 'Dispatcher' };
export const USER_STATUSES = { invited: 'Invited', active: 'Active', inactive: 'Inactive' };
export const ACTIONS = { view: 'View', add: 'Add', edit: 'Edit', export: 'Export' };
export const countUsers = (number) => `${number} ${number === 1 ? 'user' : 'users'}`;
