// TEM Type Definitions

import { DefaultSession } from 'next-auth';

// Extend NextAuth session types (NextAuth v5)
declare module 'next-auth' {
  interface Session {
    user: {
      id: string;
      username: string;
      role: string;
      roleId: number;
      officerId?: number;
      badgeNumber?: string;
    } & DefaultSession['user'];
  }

  interface User {
    id: string;
    username: string;
    role: string;
    roleId: number;
    officerId?: number;
    badgeNumber?: string;
  }
}

// Role types
export type RoleName =
  | 'administrator'
  | 'supervisor'
  | 'traffic_enforcer'
  | 'cashier'
  | 'front_desk'
  | 'citizen';

// Permission types
export const PERMISSIONS = {
  dashboard: 'dashboard',
  reports: 'reports',
  audit: 'audit',
  users: 'users',
  roles: 'roles',
  backup: 'backup',
  notifications: 'notifications',
  appeals: 'appeals',
  appeals_fine: 'appeals_fine',
  drivers: 'drivers',
  drivers_view: 'drivers_view',
  vehicles: 'vehicles',
  vehicles_view: 'vehicles_view',
  violations: 'violations',
  violations_view: 'violations_view',
  citations: 'citations',
  citations_view: 'citations_view',
  payments: 'payments',
  payments_view: 'payments_view',
  evidence: 'evidence',
  evidence_view: 'evidence_view',
  map: 'map',
  map_view: 'map_view',
  gps: 'gps',
  front_desk: 'front_desk',
  portal: 'portal',
} as const;

export type Permission = (typeof PERMISSIONS)[keyof typeof PERMISSIONS];

// Role permission matrix
export const ROLE_PERMISSIONS: Record<RoleName, Permission[]> = {
  administrator: [
    'dashboard', 'reports', 'audit', 'users', 'roles', 'backup',
    'notifications', 'appeals', 'appeals_fine', 'drivers_view',
    'vehicles_view', 'violations_view', 'citations_view', 'payments_view',
    'evidence_view', 'map_view',
  ],
  supervisor: [
    'dashboard', 'reports', 'drivers', 'vehicles', 'violations',
    'citations', 'evidence', 'map', 'gps', 'appeals', 'appeals_fine',
  ],
  traffic_enforcer: [
    'dashboard', 'drivers', 'vehicles', 'violations', 'citations',
    'evidence', 'map', 'gps',
  ],
  cashier: [
    'dashboard', 'payments', 'violations_view', 'citations_view',
    'drivers_view', 'vehicles_view',
  ],
  front_desk: ['dashboard', 'front_desk'],
  citizen: ['portal', 'appeals'],
};

// Navigation items by role
export interface NavItem {
  label: string;
  href: string;
  icon: string;
  permission?: Permission;
  children?: NavItem[];
}

export const NAV_ITEMS: NavItem[] = [
  { label: 'Dashboard', href: '/dashboard', icon: 'LayoutDashboard', permission: 'dashboard' },
  { label: 'Drivers', href: '/dashboard/drivers', icon: 'Users', permission: 'drivers' },
  { label: 'Vehicles', href: '/dashboard/vehicles', icon: 'Car', permission: 'vehicles' },
  { label: 'Violations', href: '/dashboard/violations', icon: 'AlertTriangle', permission: 'violations' },
  { label: 'Citations', href: '/dashboard/citations', icon: 'FileText', permission: 'citations' },
  { label: 'Payments', href: '/dashboard/payments', icon: 'CreditCard', permission: 'payments' },
  { label: 'Appeals', href: '/dashboard/appeals', icon: 'Scale', permission: 'appeals' },
  { label: 'Front Desk', href: '/dashboard/front-desk', icon: 'Building', permission: 'front_desk' },
  { label: 'Map / GPS', href: '/dashboard/map', icon: 'Map', permission: 'map' },
  { label: 'Users', href: '/dashboard/users', icon: 'UserCog', permission: 'users' },
  { label: 'Roles', href: '/dashboard/roles', icon: 'Shield', permission: 'roles' },
  { label: 'Audit Logs', href: '/dashboard/audit', icon: 'ScrollText', permission: 'audit' },
  { label: 'Reports', href: '/dashboard/reports', icon: 'BarChart3', permission: 'reports' },
  { label: 'Notifications', href: '/dashboard/notifications', icon: 'Bell', permission: 'notifications' },
];

// API response types
export interface ApiResponse<T = any> {
  success: boolean;
  data?: T;
  error?: string;
  message?: string;
  pagination?: {
    page: number;
    limit: number;
    total: number;
    totalPages: number;
  };
}

// Form types
export interface DriverFormData {
  licenseNumber: string;
  firstName: string;
  lastName: string;
  middleName?: string;
  dateOfBirth?: string;
  address?: string;
  phone?: string;
  email?: string;
  licenseType?: string;
  licenseExpiry?: string;
  status?: 'active' | 'suspended' | 'revoked';
}

export interface VehicleFormData {
  plateNumber: string;
  driverId?: number;
  make?: string;
  model?: string;
  year?: number;
  color?: string;
  vehicleType?: string;
  registrationExpiry?: string;
  status?: 'active' | 'impounded' | 'deregistered';
}

export interface ViolationFormData {
  driverId: number;
  vehicleId?: number;
  violationTypeId: number;
  location?: string;
  latitude?: number;
  longitude?: number;
  violationDate: string;
  description?: string;
  fineAmount: number;
  notes?: string;
}

export interface CitationFormData {
  violationId: number;
  dueDate: string;
}

export interface PaymentFormData {
  violationId: number;
  amount: number;
  paymentMethod: 'cash' | 'card' | 'online' | 'check';
  receiptNumber?: string;
  notes?: string;
}

export interface AppealFormData {
  violationId: number;
  appellantName: string;
  reason: string;
}

export interface UserFormData {
  username: string;
  email: string;
  password: string;
  fullName: string;
  phone?: string;
  roleId: number;
  isActive?: boolean;
}