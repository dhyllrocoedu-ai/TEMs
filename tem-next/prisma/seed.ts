import { PrismaClient, DriverStatus, VehicleStatus, ViolationStatus, CitationStatus, AccountStatus, OfficerStatus, DutyStatus } from '@prisma/client';
import bcrypt from 'bcryptjs';

const prisma = new PrismaClient();

async function main() {
  console.log('🌱 Starting database seed...');

  // Create roles
  const roles = [
    { name: 'administrator', description: 'Full system access' },
    { name: 'supervisor', description: 'Supervisory access' },
    { name: 'traffic_enforcer', description: 'Traffic enforcer access' },
    { name: 'cashier', description: 'Payment processing access' },
    { name: 'front_desk', description: 'Front desk operations' },
    { name: 'citizen', description: 'Citizen portal access' },
  ];

  for (const role of roles) {
    await prisma.role.upsert({
      where: { name: role.name },
      update: {},
      create: role,
    });
  }
  console.log('✅ Roles created');

  // Get role IDs
  const adminRole = await prisma.role.findUnique({ where: { name: 'administrator' } });
  const supervisorRole = await prisma.role.findUnique({ where: { name: 'supervisor' } });
  const enforcerRole = await prisma.role.findUnique({ where: { name: 'traffic_enforcer' } });
  const cashierRole = await prisma.role.findUnique({ where: { name: 'cashier' } });
  const frontDeskRole = await prisma.role.findUnique({ where: { name: 'front_desk' } });

  // Create admin user
  const hashedPassword = await bcrypt.hash('admin123', 12);
  await prisma.user.upsert({
    where: { username: 'admin' },
    update: {},
    create: {
      username: 'admin',
      email: 'admin@tem.gov.ph',
      password: hashedPassword,
      fullName: 'System Administrator',
      phone: '+639123456789',
      roleId: adminRole!.id,
      isActive: true,
      accountStatus: 'approved' as AccountStatus,
      lastLogin: new Date(),
    },
  });
  console.log('✅ Admin user created (admin / admin123)');

  // Create supervisor user
  const supervisorPassword = await bcrypt.hash('supervisor123', 12);
  await prisma.user.upsert({
    where: { username: 'supervisor' },
    update: {},
    create: {
      username: 'supervisor',
      email: 'supervisor@tem.gov.ph',
      password: supervisorPassword,
      fullName: 'Juan Dela Cruz',
      phone: '+639123456780',
      roleId: supervisorRole!.id,
      isActive: true,
      accountStatus: 'approved' as AccountStatus,
    },
  });
  console.log('✅ Supervisor user created (supervisor / supervisor123)');

  // Create enforcer user with officer profile
  const enforcerPassword = await bcrypt.hash('enforcer123', 12);
  const enforcerUser = await prisma.user.upsert({
    where: { username: 'enforcer' },
    update: {},
    create: {
      username: 'enforcer',
      email: 'enforcer@tem.gov.ph',
      password: enforcerPassword,
      fullName: 'Pedro Santos',
      phone: '+639123456781',
      roleId: enforcerRole!.id,
      isActive: true,
      accountStatus: 'approved' as AccountStatus,
    },
  });

  await prisma.officer.upsert({
    where: { userId: enforcerUser.id },
    update: {},
    create: {
      userId: enforcerUser.id,
      badgeNumber: 'ENF-001',
      rank: 'Traffic Enforcer',
      station: 'Traffic Enforcement Division',
      status: 'active' as OfficerStatus,
      dutyStatus: 'online' as DutyStatus,
    },
  });
  console.log('✅ Enforcer user created (enforcer / enforcer123)');

  // Create cashier user
  const cashierPassword = await bcrypt.hash('cashier123', 12);
  await prisma.user.upsert({
    where: { username: 'cashier' },
    update: {},
    create: {
      username: 'cashier',
      email: 'cashier@tem.gov.ph',
      password: cashierPassword,
      fullName: 'Maria Garcia',
      phone: '+639123456782',
      roleId: cashierRole!.id,
      isActive: true,
      accountStatus: 'approved' as AccountStatus,
    },
  });
  console.log('✅ Cashier user created (cashier / cashier123)');

  // Create front desk user
  const frontDeskPassword = await bcrypt.hash('frontdesk123', 12);
  await prisma.user.upsert({
    where: { username: 'frontdesk' },
    update: {},
    create: {
      username: 'frontdesk',
      email: 'frontdesk@tem.gov.ph',
      password: frontDeskPassword,
      fullName: 'Ana Reyes',
      phone: '+639123456783',
      roleId: frontDeskRole!.id,
      isActive: true,
      accountStatus: 'approved' as AccountStatus,
    },
  });
  console.log('✅ Front desk user created (frontdesk / frontdesk123)');

  // Create violation types
  const violationTypes = [
    { code: 'SPD-001', name: 'Speeding', description: 'Exceeding the speed limit', baseFine: 1500, category: 'Moving Violation' },
    { code: 'RLV-001', name: 'Red Light Violation', description: 'Running a red traffic light', baseFine: 2000, category: 'Moving Violation' },
    { code: 'NSB-001', name: 'No Seatbelt', description: 'Failure to wear seatbelt', baseFine: 500, category: 'Safety Violation' },
    { code: 'ILP-001', name: 'Illegal Parking', description: 'Parking in prohibited areas', baseFine: 500, category: 'Parking Violation' },
    { code: 'NOL-001', name: 'No License', description: 'Driving without a valid license', baseFine: 3000, category: 'Documentation' },
    { code: 'EXR-001', name: 'Expired Registration', description: 'Vehicle registration expired', baseFine: 2000, category: 'Documentation' },
    { code: 'RKD-001', name: 'Reckless Driving', description: 'Dangerous driving behavior', baseFine: 5000, category: 'Moving Violation' },
    { code: 'NHM-001', name: 'No Helmet', description: 'Motorcycle rider without helmet', baseFine: 1000, category: 'Safety Violation' },
    { code: 'OVL-001', name: 'Overloading', description: 'Exceeding passenger/cargo capacity', baseFine: 2000, category: 'Safety Violation' },
    { code: 'IUT-001', name: 'Illegal U-Turn', description: 'Making U-turn in prohibited area', baseFine: 1000, category: 'Moving Violation' },
  ];

  for (const vt of violationTypes) {
    await prisma.violationType.upsert({
      where: { code: vt.code },
      update: {},
      create: vt,
    });
  }
  console.log('✅ Violation types created');

  // Create sample drivers
  const drivers = [
    { licenseNumber: 'DL-2024-001', firstName: 'Roberto', lastName: 'Garcia', middleName: 'M', dateOfBirth: new Date('1985-03-15'), address: '123 Rizal St, Manila', phone: '+639111111111', email: 'roberto@email.com', licenseType: 'Professional', licenseExpiry: new Date('2027-03-15'), status: 'active' as DriverStatus },
    { licenseNumber: 'DL-2024-002', firstName: 'Ana', lastName: 'Lopez', dateOfBirth: new Date('1990-07-22'), address: '456 Mabini Ave, Quezon City', phone: '+639222222222', email: 'ana@email.com', licenseType: 'Non-Professional', licenseExpiry: new Date('2026-07-22'), status: 'active' as DriverStatus },
    { licenseNumber: 'DL-2024-003', firstName: 'Jose', lastName: 'Santos', middleName: 'R', dateOfBirth: new Date('1978-11-08'), address: '789 Bonifacio Blvd, Makati', phone: '+639333333333', email: 'jose@email.com', licenseType: 'Professional', licenseExpiry: new Date('2025-11-08'), status: 'suspended' as DriverStatus },
    { licenseNumber: 'DL-2024-004', firstName: 'Maria', lastName: 'Reyes', dateOfBirth: new Date('1995-01-30'), address: '321 Luna St, Pasig', phone: '+639444444444', email: 'maria@email.com', licenseType: 'Non-Professional', licenseExpiry: new Date('2027-01-30'), status: 'active' as DriverStatus },
    { licenseNumber: 'DL-2024-005', firstName: 'Carlos', lastName: 'Cruz', middleName: 'T', dateOfBirth: new Date('1982-09-12'), address: '654 Del Pilar Rd, Taguig', phone: '+639555555555', email: 'carlos@email.com', licenseType: 'Professional', licenseExpiry: new Date('2024-09-12'), status: 'active' as DriverStatus },
  ];

  for (const driver of drivers) {
    await prisma.driver.upsert({
      where: { licenseNumber: driver.licenseNumber },
      update: {},
      create: driver,
    });
  }
  console.log('✅ Sample drivers created');

  // Create sample vehicles
  const vehicles = [
    { plateNumber: 'ABC-1234', make: 'Toyota', model: 'Vios', year: 2022, color: 'White', vehicleType: 'Sedan', registrationExpiry: new Date('2026-06-30'), status: 'active' as VehicleStatus },
    { plateNumber: 'DEF-5678', make: 'Honda', model: 'Civic', year: 2023, color: 'Black', vehicleType: 'Sedan', registrationExpiry: new Date('2026-08-15'), status: 'active' as VehicleStatus },
    { plateNumber: 'GHI-9012', make: 'Suzuki', model: 'Swift', year: 2021, color: 'Red', vehicleType: 'Hatchback', registrationExpiry: new Date('2025-12-31'), status: 'active' as VehicleStatus },
    { plateNumber: 'JKL-3456', make: 'Yamaha', model: 'NMAX', year: 2023, color: 'Blue', vehicleType: 'Motorcycle', registrationExpiry: new Date('2026-03-20'), status: 'active' as VehicleStatus },
    { plateNumber: 'MNO-7890', make: 'Ford', model: 'Ranger', year: 2022, color: 'Silver', vehicleType: 'Pickup', registrationExpiry: new Date('2025-09-30'), status: 'active' as VehicleStatus },
  ];

  for (const vehicle of vehicles) {
    await prisma.vehicle.upsert({
      where: { plateNumber: vehicle.plateNumber },
      update: {},
      create: vehicle,
    });
  }
  console.log('✅ Sample vehicles created');

  // Get officer reference
  const officer = await prisma.officer.findUnique({ where: { badgeNumber: 'ENF-001' } });

  // Get references for creating violations
  const driver1 = await prisma.driver.findUnique({ where: { licenseNumber: 'DL-2024-001' } });
  const driver2 = await prisma.driver.findUnique({ where: { licenseNumber: 'DL-2024-002' } });
  const vehicle1 = await prisma.vehicle.findUnique({ where: { plateNumber: 'ABC-1234' } });
  const vehicle2 = await prisma.vehicle.findUnique({ where: { plateNumber: 'DEF-5678' } });
  const speedingType = await prisma.violationType.findUnique({ where: { code: 'SPD-001' } });
  const redLightType = await prisma.violationType.findUnique({ where: { code: 'RLV-001' } });
  const noSeatbeltType = await prisma.violationType.findUnique({ where: { code: 'NSB-001' } });

  // Create sample violations
  if (officer && driver1 && vehicle1 && speedingType) {
    const violation = await prisma.violation.create({
      data: {
        violationNumber: 'VIO-260609-A1B2C3',
        driverId: driver1.id,
        vehicleId: vehicle1.id,
        officerId: officer.id,
        violationTypeId: speedingType.id,
        location: 'EDSA cor Ortigas Ave, Mandaluyong',
        latitude: 14.5841,
        longitude: 121.0578,
        violationDate: new Date('2026-06-09T08:30:00'),
        description: 'Driver was clocked at 80 kph in a 60 kph zone',
        fineAmount: speedingType.baseFine,
        status: 'pending' as ViolationStatus,
      },
    });

    await prisma.citation.create({
      data: {
        citationNumber: 'CIT-260609-D4E5F6',
        violationId: violation.id,
        issuedAt: new Date('2026-06-09T08:35:00'),
        dueDate: new Date('2026-07-09'),
        status: 'issued' as CitationStatus,
      },
    });
  }

  if (officer && driver2 && vehicle2 && redLightType) {
    const violation = await prisma.violation.create({
      data: {
        violationNumber: 'VIO-260608-G7H8I9',
        driverId: driver2.id,
        vehicleId: vehicle2.id,
        officerId: officer.id,
        violationTypeId: redLightType.id,
        location: 'Ayala Ave cor Paseo de Roxas, Makati',
        latitude: 14.5547,
        longitude: 121.0244,
        violationDate: new Date('2026-06-08T14:15:00'),
        description: 'Ran red light at intersection',
        fineAmount: redLightType.baseFine,
        status: 'cited' as ViolationStatus,
      },
    });

    await prisma.citation.create({
      data: {
        citationNumber: 'CIT-260608-J1K2L3',
        violationId: violation.id,
        issuedAt: new Date('2026-06-08T14:20:00'),
        dueDate: new Date('2026-07-08'),
        status: 'issued' as CitationStatus,
      },
    });
  }

  if (officer && driver1 && noSeatbeltType) {
    await prisma.violation.create({
      data: {
        violationNumber: 'VIO-260607-M4N5O6',
        driverId: driver1.id,
        officerId: officer.id,
        violationTypeId: noSeatbeltType.id,
        location: 'C5 Road, Pasig',
        latitude: 14.5362,
        longitude: 121.0784,
        violationDate: new Date('2026-06-07T10:45:00'),
        description: 'Driver not wearing seatbelt',
        fineAmount: noSeatbeltType.baseFine,
        status: 'paid' as ViolationStatus,
      },
    });
  }
  console.log('✅ Sample violations and citations created');

  console.log('\n🎉 Database seeding completed successfully!');
  console.log('\n📋 Default Credentials:');
  console.log('   Admin:      admin / admin123');
  console.log('   Supervisor: supervisor / supervisor123');
  console.log('   Enforcer:   enforcer / enforcer123');
  console.log('   Cashier:    cashier / cashier123');
  console.log('   Front Desk: frontdesk / frontdesk123');
}

main()
  .catch((e) => {
    console.error('❌ Error seeding database:', e);
    process.exit(1);
  })
  .finally(async () => {
    await prisma.$disconnect();
  });