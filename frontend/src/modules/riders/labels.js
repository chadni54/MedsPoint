export const RIDER_TYPES = { in_house: 'In-house', freelance: 'Freelance' };
export const RIDER_TYPE_HINTS = { in_house: 'Own rider', freelance: 'Gets deliveries assigned by staff' };
export const RIDER_STATUSES = { active: 'Active', inactive: 'Inactive' };
export const RIDER_TABS = { '': 'All', active: 'Active', inactive: 'Inactive' };
export const PIN_STATUSES = { set: 'Set', temporary: 'Temporary', locked: 'Locked' };

/** "048213" as "048 213" */
export const formatPin = (pin) => `${pin.slice(0, 3)} ${pin.slice(3)}`;
