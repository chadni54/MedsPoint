import { ArchiveBoxIcon, BeakerIcon, BellIcon, BuildingOffice2Icon, ClipboardDocumentListIcon, EnvelopeIcon, Squares2X2Icon, UserCircleIcon, UsersIcon } from '@heroicons/vue/24/outline';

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
      // The badge is the number of medicines that need attention.
      { label: 'Inventory', route: 'inventory', icon: ArchiveBoxIcon, permission: 'inventory.view', hasStockAlerts: true },
    ],
  },
  {
    title: 'Manage',
    items: [
      { label: 'GP surgeries', route: 'gp-surgeries', icon: BuildingOffice2Icon, permission: 'settings.manage' },
      { label: 'Medicines', route: 'medicines', icon: BeakerIcon, permission: 'settings.manage' },
    ],
  },
];
