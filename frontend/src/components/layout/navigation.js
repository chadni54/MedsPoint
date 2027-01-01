import { ArchiveBoxIcon, ArrowUturnLeftIcon, BeakerIcon, BellIcon, CalendarDaysIcon, ClipboardDocumentListIcon, ClockIcon, Cog6ToothIcon, CubeIcon, DocumentMagnifyingGlassIcon, EnvelopeIcon, ExclamationTriangleIcon, IdentificationIcon, QueueListIcon, Squares2X2Icon, TruckIcon, UserCircleIcon, UserGroupIcon, UsersIcon } from '@heroicons/vue/24/outline';

// Add a module here when its pages exist. Groups without a visible page are not shown.
export const navigation = [
  {
    title: 'Main',
    items: [
      { label: 'Dashboard', route: 'dashboard', icon: Squares2X2Icon },
      { label: 'My account', route: 'my-account', icon: UserCircleIcon },
    ],
  },
  {
    title: 'Pharmacy',
    items: [
      { label: 'Patients & customers', route: 'patients', icon: UsersIcon, permission: 'patients.view' },
      { label: 'Reminders', route: 'reminders', icon: BellIcon, permission: 'reminders.view' },
      { label: 'GP requests', route: 'gp-requests', icon: EnvelopeIcon, permission: 'gp_requests.view' },
      { label: 'Orders', route: 'orders', icon: ClipboardDocumentListIcon, permission: 'orders.view' },
      { label: 'Medicines', route: 'medicines', icon: BeakerIcon, permission: 'medicines.view' },
      // The badge is the number of medicines that are low in stock.
      { label: 'Inventory', route: 'inventory', icon: ArchiveBoxIcon, permission: 'inventory.view', hasStockAlerts: true },
    ],
  },
  {
    title: 'Delivery',
    items: [
      { label: 'Delivery requests', route: 'deliveries', icon: TruckIcon, permission: 'deliveries.view' },
      { label: 'Packages', route: 'packages', icon: CubeIcon, permission: 'packages.view' },
      { label: 'Delivery lists', route: 'delivery-lists', icon: QueueListIcon, permission: 'deliveries.view' },
      { label: 'Schedule', route: 'schedule', icon: CalendarDaysIcon, permission: 'deliveries.view' },
      { label: 'Failed deliveries', route: 'failed-deliveries', icon: ExclamationTriangleIcon, permission: 'deliveries.view' },
      { label: 'Returns', route: 'returns', icon: ArrowUturnLeftIcon, permission: 'deliveries.view' },
      { label: 'Delivery history', route: 'delivery-history', icon: ClockIcon, permission: 'deliveries.view' },
    ],
  },
  {
    title: 'Manage',
    items: [{ label: 'Riders', route: 'riders', icon: IdentificationIcon, permission: 'riders.manage' }],
  },
  {
    title: 'Admin',
    items: [
      // The page has a tab for each of the two permissions.
      { label: 'Users & roles', route: 'users', icon: UserGroupIcon, permission: 'users.manage' },
      { label: 'Settings', route: 'settings', icon: Cog6ToothIcon, permission: 'settings.manage' },
      { label: 'Activity logs', route: 'activity-logs', icon: DocumentMagnifyingGlassIcon, permission: 'activity_logs.view' },
    ],
  },
];
