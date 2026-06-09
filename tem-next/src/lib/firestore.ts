import { getFirestoreDb } from './firebase-admin';
import {
  User,
  Role,
  Officer,
  Driver,
  Vehicle,
  Violation,
  ViolationType,
  Citation,
  Payment,
  Appeal,
  UserRole,
} from '@/types';

// Helper to convert Firestore document to typed object
function docToData<T>(doc: any): T | null {
  if (!doc.exists) return null;
  const data = doc.data();
  return {
    id: doc.id,
    ...data,
    // Convert Firestore Timestamps to Date
    createdAt: data.createdAt?.toDate?.() || data.createdAt,
    updatedAt: data.updatedAt?.toDate?.() || data.updatedAt,
    lastLogin: data.lastLogin?.toDate?.() || data.lastLogin,
    dateOfBirth: data.dateOfBirth?.toDate?.() || data.dateOfBirth,
    licenseExpiry: data.licenseExpiry?.toDate?.() || data.licenseExpiry,
    registrationExpiry: data.registrationExpiry?.toDate?.() || data.registrationExpiry,
    violationDate: data.violationDate?.toDate?.() || data.violationDate,
    issuedAt: data.issuedAt?.toDate?.() || data.issuedAt,
    dueDate: data.dueDate?.toDate?.() || data.dueDate,
    paymentDate: data.paymentDate?.toDate?.() || data.paymentDate,
  } as T;
}

// Helper to convert Firestore query snapshot to array
function snapshotToArray<T>(snapshot: any): T[] {
  return snapshot.docs.map((doc: any) => docToData<T>(doc)).filter(Boolean) as T[];
}

// ============ ROLES ============

export async function getRoleById(id: string): Promise<Role | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('roles').doc(id).get();
  return docToData<Role>(doc);
}

export async function getRoleByName(name: UserRole): Promise<Role | null> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('roles').where('name', '==', name).limit(1).get();
  const roles = snapshotToArray<Role>(snapshot);
  return roles[0] || null;
}

export async function getAllRoles(): Promise<Role[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('roles').orderBy('name').get();
  return snapshotToArray<Role>(snapshot);
}

// ============ USERS ============

export async function getUserById(id: string): Promise<User | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('users').doc(id).get();
  return docToData<User>(doc);
}

export async function getUserByUsername(username: string): Promise<User | null> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('users').where('username', '==', username).limit(1).get();
  const users = snapshotToArray<User>(snapshot);
  return users[0] || null;
}

export async function getUserByEmail(email: string): Promise<User | null> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('users').where('email', '==', email).limit(1).get();
  const users = snapshotToArray<User>(snapshot);
  return users[0] || null;
}

export async function getUserByUsernameOrEmail(identifier: string): Promise<User | null> {
  return (await getUserByUsername(identifier)) || (await getUserByEmail(identifier));
}

export async function createUser(userData: Omit<User, 'id' | 'createdAt' | 'updatedAt'>): Promise<User> {
  const db = getFirestoreDb();
  const now = new Date();
  const docRef = await db.collection('users').add({
    ...userData,
    createdAt: now,
    updatedAt: now,
  });
  const doc = await docRef.get();
  return docToData<User>(doc)!;
}

export async function updateUser(id: string, data: Partial<User>): Promise<void> {
  const db = getFirestoreDb();
  await db.collection('users').doc(id).update({
    ...data,
    updatedAt: new Date(),
  });
}

export async function getAllUsers(): Promise<User[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('users').orderBy('createdAt', 'desc').get();
  return snapshotToArray<User>(snapshot);
}

// ============ OFFICERS ============

export async function getOfficerByUserId(userId: string): Promise<Officer | null> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('officers').where('userId', '==', userId).limit(1).get();
  const officers = snapshotToArray<Officer>(snapshot);
  return officers[0] || null;
}

export async function createOfficer(officerData: Omit<Officer, 'id'>): Promise<Officer> {
  const db = getFirestoreDb();
  const docRef = await db.collection('officers').add(officerData);
  const doc = await docRef.get();
  return docToData<Officer>(doc)!;
}

// ============ DRIVERS ============

export async function getDriverById(id: string): Promise<Driver | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('drivers').doc(id).get();
  return docToData<Driver>(doc);
}

export async function getAllDrivers(): Promise<Driver[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('drivers').orderBy('lastName').get();
  return snapshotToArray<Driver>(snapshot);
}

export async function createDriver(data: Omit<Driver, 'id'>): Promise<Driver> {
  const db = getFirestoreDb();
  const docRef = await db.collection('drivers').add(data);
  const doc = await docRef.get();
  return docToData<Driver>(doc)!;
}

// ============ VEHICLES ============

export async function getVehicleById(id: string): Promise<Vehicle | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('vehicles').doc(id).get();
  return docToData<Vehicle>(doc);
}

export async function getAllVehicles(): Promise<Vehicle[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('vehicles').orderBy('plateNumber').get();
  return snapshotToArray<Vehicle>(snapshot);
}

export async function createVehicle(data: Omit<Vehicle, 'id'>): Promise<Vehicle> {
  const db = getFirestoreDb();
  const docRef = await db.collection('vehicles').add(data);
  const doc = await docRef.get();
  return docToData<Vehicle>(doc)!;
}

// ============ VIOLATION TYPES ============

export async function getViolationTypeById(id: string): Promise<ViolationType | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('violationTypes').doc(id).get();
  return docToData<ViolationType>(doc);
}

export async function getAllViolationTypes(): Promise<ViolationType[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('violationTypes').orderBy('code').get();
  return snapshotToArray<ViolationType>(snapshot);
}

export async function createViolationType(data: Omit<ViolationType, 'id'>): Promise<ViolationType> {
  const db = getFirestoreDb();
  const docRef = await db.collection('violationTypes').add(data);
  const doc = await docRef.get();
  return docToData<ViolationType>(doc)!;
}

// ============ VIOLATIONS ============

export async function getViolationById(id: string): Promise<Violation | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('violations').doc(id).get();
  return docToData<Violation>(doc);
}

export async function getAllViolations(): Promise<Violation[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('violations').orderBy('violationDate', 'desc').get();
  return snapshotToArray<Violation>(snapshot);
}

export async function getViolationsByOfficerId(officerId: string): Promise<Violation[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('violations')
    .where('officerId', '==', officerId)
    .orderBy('violationDate', 'desc')
    .get();
  return snapshotToArray<Violation>(snapshot);
}

export async function createViolation(data: Omit<Violation, 'id'>): Promise<Violation> {
  const db = getFirestoreDb();
  const docRef = await db.collection('violations').add(data);
  const doc = await docRef.get();
  return docToData<Violation>(doc)!;
}

// ============ CITATIONS ============

export async function getCitationById(id: string): Promise<Citation | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('citations').doc(id).get();
  return docToData<Citation>(doc);
}

export async function getAllCitations(): Promise<Citation[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('citations').orderBy('issuedAt', 'desc').get();
  return snapshotToArray<Citation>(snapshot);
}

export async function createCitation(data: Omit<Citation, 'id'>): Promise<Citation> {
  const db = getFirestoreDb();
  const docRef = await db.collection('citations').add(data);
  const doc = await docRef.get();
  return docToData<Citation>(doc)!;
}

// ============ PAYMENTS ============

export async function getPaymentById(id: string): Promise<Payment | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('payments').doc(id).get();
  return docToData<Payment>(doc);
}

export async function getAllPayments(): Promise<Payment[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('payments').orderBy('paymentDate', 'desc').get();
  return snapshotToArray<Payment>(snapshot);
}

export async function createPayment(data: Omit<Payment, 'id'>): Promise<Payment> {
  const db = getFirestoreDb();
  const docRef = await db.collection('payments').add(data);
  const doc = await docRef.get();
  return docToData<Payment>(doc)!;
}

// ============ APPEALS ============

export async function getAppealById(id: string): Promise<Appeal | null> {
  const db = getFirestoreDb();
  const doc = await db.collection('appeals').doc(id).get();
  return docToData<Appeal>(doc);
}

export async function getAllAppeals(): Promise<Appeal[]> {
  const db = getFirestoreDb();
  const snapshot = await db.collection('appeals').orderBy('createdAt', 'desc').get();
  return snapshotToArray<Appeal>(snapshot);
}

export async function createAppeal(data: Omit<Appeal, 'id' | 'createdAt'>): Promise<Appeal> {
  const db = getFirestoreDb();
  const docRef = await db.collection('appeals').add({
    ...data,
    createdAt: new Date(),
  });
  const doc = await docRef.get();
  return docToData<Appeal>(doc)!;
}

// ============ DASHBOARD STATS ============

export async function getDashboardStats() {
  const db = getFirestoreDb();
  
  const [violationsSnap, citationsSnap, paymentsSnap, driversSnap, officersSnap] = await Promise.all([
    db.collection('violations').get(),
    db.collection('citations').get(),
    db.collection('payments').get(),
    db.collection('drivers').get(),
    db.collection('officers').get(),
  ]);

  const totalRevenue = paymentsSnap.docs.reduce((sum, doc) => sum + (doc.data().amount || 0), 0);
  const pendingCitations = citationsSnap.docs.filter(d => d.data().status === 'issued').length;
  const activeOfficers = officersSnap.docs.filter(d => d.data().dutyStatus === 'online').length;

  return {
    totalViolations: violationsSnap.size,
    totalCitations: citationsSnap.size,
    pendingCitations,
    totalRevenue,
    totalDrivers: driversSnap.size,
    activeOfficers,
  };
}