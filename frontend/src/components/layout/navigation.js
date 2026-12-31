import { BuildingOffice2Icon, Squares2X2Icon, UsersIcon } from '@heroicons/vue/24/outline';

// Add a module here when its pages exist. Groups without a visible page are not shown.
export const navigation = [
  { title: 'Main', items: [{ label: 'Dashboard', route: 'dashboard', icon: Squares2X2Icon }] },
  {
    title: 'Pharmacy',
    items: [{ label: 'Patients & customers', route: 'patients', icon: UsersIcon, permission: 'patients.view' }],
  },
  {
    title: 'Manage',
    items: [{ label: 'GP surgeries', route: 'gp-surgeries', icon: BuildingOffice2Icon, permission: 'settings.manage' }],
  },
];
