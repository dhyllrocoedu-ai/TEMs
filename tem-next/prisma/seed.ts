/**
 * Firestore Seed Script
 * Populates the Firestore database with initial data
 * Run with: npx tsx prisma/seed.ts
 */

import { initializeApp, cert, getApps } from 'firebase-admin/app';
import { getFirestore, Timestamp } from 'firebase-admin/firestore';
import bcrypt from 'bcryptjs';

// Initialize Firebase Admin
if (getApps().length === 0) {
  const serviceAccount = JSON.parse(
    process.env.FIREBASE_SERVICE_ACCOUNT || '{}'
  );
  initializeApp({
    credential: cert(serviceAccount),
    databaseURL: `https://${process.env.NEXT_PUBLIC_FIREBASE_PROJECT_ID}.firebaseio.com`,
  });
}

const db = getFirestore();

async function seed() {
  console.log('🌱 Starting Firestore seed...');

  // Helper to create document with auto-ID
  async function createDoc(collection: string, data: Record<string, any>) {
    const docRef = await db.collection(collection).add({
      ...data,
      createdAt: Timestamp.now(),
      updatedAt: Timestamp.now(),
    });
    console.log(`  ✅ Created ${collection}/${docRef.id}`);
    return docRef.id;
  }

  // 1. Create Roles
  console.log('\n📋 Creating roles...');
  const roles = [
    { name: 'administrator', description: 'Full system access' },
    { name: 'supervisor', description: 'Supervise enforcers and operations' },
    { name: 'traffic_enforcer', description: 'Issue violations and citations' },
    { name: 'cashier', description: 'Process payments' },
    { name: 'front_desk', description: 'Register drivers and vehicles' },
    { name: 'citizen', description: 'View own records and pay citations' },
  ];

  const roleIds: Record<string, string> = {};
  for (const role of roles) {
    const id = await createDoc('roles', role);
    roleIds[role.name] = id;
  }

  // 2. Create Users
  console.log('\n👤 Creating users...');
  const hashedPassword = await bcrypt.hash('admin123', 10);

  const users = [
    {
      username: 'admin',
      email: 'admin@tem.gov.ph',
      password: hashedPassword,
      fullName: 'System Administrator',
      phone: '09123456789',
      roleId: roleIds['administrator'],
      isActive: true,
      accountStatus: 'approved',
    },
    {
      username: 'supervisor',
      email: 'supervisor@tem.gov.ph',
      password: await bcrypt.hash('supervisor123', 10),
      fullName: 'John Supervisor',
      phone: '09123456780',
      roleId: roleIds['supervisor'],
      isActive: true,
      accountStatus: 'approved',
    },
    {
      username: 'enforcer',
      email: 'enforcer@tem.gov.ph',
      password: await bcrypt.hash('enforcer123', 10),
      fullName: 'Mike Enforcer',
      phone: '09123456781',
      roleId: roleIds['traffic_enforcer'],
      isActive: true,
      accountStatus: 'approved',
    },
    {
      username: 'cashier',
      email: 'cashier@tem.gov.ph',
      password: await bcrypt.hash('cashier123', 10),
      fullName: 'Sarah Cashier',
      phone: '09123456782',
      roleId: roleIds['cashier'],
      isActive: true,
      accountStatus: 'approved',
    },
    {
      username: 'frontdesk',
      email: 'frontdesk@tem.gov.ph',
      password: await bcrypt.hash('frontdesk123', 10),
      fullName: 'Lisa Front Desk',
      phone: '09123456783',
      roleId: roleIds['front_desk'],
      isActive: true,
      accountStatus: 'approved',
    },
  ];

  const userIds: Record<string, string> = {};
  for (const user of users) {
    const id = await createDoc('users', user);
    userIds[user.username] = id;
  }

  // 3. Create Officers for enforcer users
  console.log('\n👮 Creating officers...');
  const officerId = await createDoc('officers', {
    userId: userIds['enforcer'],
    badgeNumber: 'ENF-001',
    rank: 'Traffic Enforcer I',
    station: 'Main Station',
    status: 'active',
    dutyStatus: 'online',
  });

  // 4. Create Violation Types
  console.log('\n⚠️ Creating violation types...');
  const violationTypes = [
    { code: 'V001', name: 'Speeding', description: 'Exceeding the speed limit', baseFine: 1000, category: 'Moving Violation' },
    { code: 'V002', name: 'No Helmet', description: 'Riding without a helmet', baseFine: 500, category: 'Safety' },
    { code: 'V003', name: 'Illegal Parking', description: 'Parking in prohibited areas', baseFine: 750, category: 'Parking' },
    { code: 'V004', name: 'Running Red Light', description: 'Disregarding traffic signal', baseFine: 1500, category: 'Moving Violation' },
    { code: 'V005', name: 'No License', description: 'Driving without a valid license', baseFine: 3000, category: 'Documentation' },
    { code: 'V006', name: 'Unregistered Vehicle', description: 'Operating an unregistered vehicle', baseFine: 2000, category: 'Documentation' },
    { code: 'V007', name: 'Overloading', description: 'Exceeding passenger/cargo capacity', baseFine: 1500, category: 'Safety' },
    { code: 'V008', name: 'Reckless Driving', description: 'Dangerous driving behavior', baseFine: 2500, category: 'Moving Violation' },
    { code: 'V009', name: 'No Seatbelt', description: 'Not wearing seatbelt', baseFine: 500, category: 'Safety' },
    { code: 'V010', name: 'Obstruction', description: 'Obstructing traffic flow', baseFine: 1000, category: 'Moving Violation' },
  ];

  const vtIds: Record<string, string> = {};
  for (const vt of violationTypes) {
    const id = await createDoc('violationTypes', vt);
    vtIds[vt.code] = id;
  }

  // 5. Create Sample Drivers
  console.log('\n🚗 Creating sample drivers...');
  const drivers = [
    {
      licenseNumber: 'DL-2024-001',
      firstName: 'Juan',
      lastName: 'Dela Cruz',
      middleName: 'Santos',
      dateOfBirth: Timestamp.fromDate(new Date('1990-05-15')),
      address: '123 Main St, Manila',
      phone: '09171234567',
      email: 'juan@email.com',
      licenseType: 'Professional',
      licenseExpiry: Timestamp.fromDate(new Date('2027-05-15')),
      status: 'active',
    },
    {
      licenseNumber: 'DL-2024-002',
      firstName: 'Maria',
      lastName: 'Santos',
      dateOfBirth: Timestamp.fromDate(new Date('1985-08-20')),
      address: '456 Oak Ave, Quezon City',
      phone: '09181234567',
      email: 'maria@email.com',
      licenseType: 'Non-Professional',
      licenseExpiry: Timestamp.fromDate(new Date('2026-08-20')),
      status: 'active',
    },
  ];

  const driverIds: string[] = [];
  for (const driver of drivers) {
    const id = await createDoc('drivers', driver);
    driverIds.push(id);
  }

  // 6. Create Sample Vehicles
  console.log('\n🚙 Creating sample vehicles...');
  const vehicles = [
    {
      plateNumber: 'ABC-1234',
      make: 'Toyota',
      model: 'Vios',
      year: 2020,
      color: 'White',
      vehicleType: 'Sedan',
      registrationExpiry: Timestamp.fromDate(new Date('2026-12-31')),
      status: 'active',
    },
    {
      plateNumber: 'XYZ-5678',
      make: 'Honda',
      model: 'Click',
      year: 2022,
      color: 'Red',
      vehicleType: 'Motorcycle',
      registrationExpiry: Timestamp.fromDate(new Date('2026-06-30')),
      status: 'active',
    },
  ];

  const vehicleIds: string[] = [];
  for (const vehicle of vehicles) {
    const id = await createDoc('vehicles', vehicle);
    vehicleIds.push(id);
  }

  // 7. Create Sample Violations
  console.log('\n📝 Creating sample violations...');
  const violationId = await createDoc('violations', {
    violationNumber: 'VIO-2024-001',
    driverId: driverIds[0],
    vehicleId: vehicleIds[0],
    officerId: officerId,
    violationTypeId: vtIds['V001'],
    location: 'EDSA corner Ortigas Ave',
    latitude: 14.5835,
    longitude: 121.0553,
    violationDate: Timestamp.now(),
    description: 'Speeding at 80km/h in a 60km/h zone',
    fineAmount: 1500,
    status: 'cited',
  });

  // 8. Create Sample Citation
  console.log('\n📄 Creating sample citation...');
  const citationId = await createDoc('citations', {
    citationNumber: 'CIT-2024-001',
    violationId: violationId,
    issuedAt: Timestamp.now(),
    dueDate: Timestamp.fromDate(new Date(Date.now() + 30 * 24 * 60 * 60 * 1000)),
    status: 'issued',
  });

  console.log('\n✅ Seed completed successfully!');
  console.log('\n📋 Default Login Credentials:');
  console.log('   Admin:      admin / admin123');
  console.log('   Supervisor: supervisor / supervisor123');
  console.log('   Enforcer:   enforcer / enforcer123');
  console.log('   Cashier:    cashier / cashier123');
  console.log('   Front Desk: frontdesk / frontdesk123');
}

seed().catch((error) => {
  console.error('❌ Seed failed:', error);
  process.exit(1);
});