export type UserRole = 'administrator' | 'supervisor' | 'traffic_enforcer' | 'cashier' | 'front_desk' | 'citizen';

export type DriverStatus = 'active' | 'suspended' | 'revoked' | 'expired';
export type VehicleStatus = 'active' | 'suspended' | 'deregistered';
export type ViolationStatus = 'pending' | 'cited' | 'paid' | 'dismissed' | 'appealed';
export type CitationStatus = 'issued' | 'paid' | 'overdue' | 'dismissed';
export type AccountStatus = 'pending' | 'approved' | 'rejected';
export type OfficerStatus = 'active' | 'inactive' | 'suspended';
export type DutyStatus = 'online' | 'offline' | 'on_break';

export interface User {
  id: string;
  username: string;
  email: string;
  password: string;
  fullName: string;
  phone?: string;
  roleId: string;
  role?: Role;
  isActive: boolean;
  accountStatus: AccountStatus;
  lastLogin?: Date;
  createdAt: Date;
  updatedAt: Date;
  officer?: Officer;
}

export interface Role {
  id: string;
  name: UserRole;
  description?: string;
}

export interface Officer {
  id: string;
  userId: string;
  badgeNumber: string;
  rank?: string;
  station?: string;
  status: OfficerStatus;
  dutyStatus: DutyStatus;
  user?: User;
}

export interface Driver {
  id: string;
  licenseNumber: string;
  firstName: string;
  lastName: string;
  middleName?: string;
  dateOfBirth: Date;
  address?: string;
  phone?: string;
  email?: string;
  licenseType: string;
  licenseExpiry: Date;
  status: DriverStatus;
}

export interface Vehicle {
  id: string;
  plateNumber: string;
  make: string;
  model: string;
  year: number;
  color?: string;
  vehicleType: string;
  registrationExpiry: Date;
  status: VehicleStatus;
}

export interface ViolationType {
  id: string;
  code: string;
  name: string;
  description?: string;
  baseFine: number;
  category?: string;
}

export interface Violation {
  id: string;
  violationNumber: string;
  driverId: string;
  vehicleId?: string;
  officerId: string;
  violationTypeId: string;
  location: string;
  latitude?: number;
  longitude?: number;
  violationDate: Date;
  description?: string;
  fineAmount: number;
  status: ViolationStatus;
  driver?: Driver;
  vehicle?: Vehicle;
  officer?: Officer;
  violationType?: ViolationType;
}

export interface Citation {
  id: string;
  citationNumber: string;
  violationId: string;
  issuedAt: Date;
  dueDate: Date;
  status: CitationStatus;
  violation?: Violation;
}

export interface Payment {
  id: string;
  citationId: string;
  amount: number;
  paymentDate: Date;
  paymentMethod: string;
  referenceNumber?: string;
  status: string;
}

export interface Appeal {
  id: string;
  violationId: string;
  driverId: string;
  reason: string;
  status: string;
  createdAt: Date;
}

// Permissions
export type Permission = 
  | 'dashboard'
  | 'drivers'
  | 'vehicles'
  | 'violations'
  | 'citations'
  | 'payments'
  | 'appeals'
  | 'front_desk'
  | 'map'
  | 'users'
  | 'roles'
  | 'audit'
  | 'reports'
  | 'notifications'
  | '*';

export const ROLE_PERMISSIONS: Record<UserRole, Permission[]> = {
  administrator: ['*'],
  supervisor: ['dashboard', 'violations', 'reports', 'users', 'appeals', 'audit', 'map', 'notifications'],
  traffic_enforcer: ['dashboard', 'violations', 'map'],
  cashier: ['dashboard', 'citations', 'payments', 'notifications'],
  front_desk: ['dashboard', 'drivers', 'vehicles', 'front_desk', 'notifications'],
  citizen: ['violations', 'citations', 'payments', 'appeals'],
};

// NextAuth session types
declare module 'next-auth' {
  interface User {
    id: string;
    username: string;
    role: UserRole;
    roleId: string;
    officerId?: string;
    badgeNumber?: string;
  }

  interface Session {
    user: User & {
      id: string;
      username: string;
      role: UserRole;
      roleId: string;
      officerId?: string;
      badgeNumber?: string;
    };
  }
}
