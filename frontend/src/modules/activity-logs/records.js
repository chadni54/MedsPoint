/** The page of a record, and the permission that it needs. Each page checks it again. */
const PAGES = {
  patient: ['patient', 'patients.view'],
  reminder: ['reminder', 'reminders.view'],
  gp_request: ['gp-request', 'gp_requests.view'],
  order: ['order', 'orders.view'],
  package: ['package', 'packages.view'],
  medicine: ['medicine', 'medicines.view'],
  stock: ['inventory-medicine', 'inventory.view'],
  delivery: ['delivery', 'deliveries.view'],
  delivery_list: ['delivery-list', 'deliveries.view'],
  failed_delivery: ['failed-delivery', 'deliveries.view'],
  return: ['return', 'deliveries.view'],
  rider: ['rider', 'riders.manage'],
  user: ['user', 'users.manage'],
  role: ['role', 'permissions.manage'],
  gp_surgery: ['gp-surgery-edit', 'settings.manage'],
};

/** Where to open the record, or null without a page or a permission. */
export function recordPage(record, can) {
  const [name, permission] = PAGES[record?.type] ?? [];
  if (!name || !record.id || !can(permission)) return null;
  return { name, params: record.type === 'role' ? { code: record.id } : { id: record.id } };
}
