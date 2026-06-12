-- Traffic Enforcement Management System (TEMS)
-- Database Schema

CREATE DATABASE IF NOT EXISTS tems_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tems_db;

-- Roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    is_active TINYINT(1) DEFAULT 1,
    account_status ENUM('pending','approved','rejected') DEFAULT 'approved',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Officers (extends users for enforcers)
CREATE TABLE officers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    badge_number VARCHAR(20) NOT NULL UNIQUE,
    rank VARCHAR(50),
    station VARCHAR(100),
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    latitude DECIMAL(10,8) NULL,
    longitude DECIMAL(11,8) NULL,
    location_accuracy DECIMAL(8,2) NULL,
    duty_status ENUM('online','offline','break') DEFAULT 'offline',
    last_location_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Drivers
CREATE TABLE drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    license_number VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    date_of_birth DATE,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    license_type VARCHAR(20),
    license_expiry DATE,
    status ENUM('active','suspended','revoked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Vehicles
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(20) NOT NULL UNIQUE,
    driver_id INT,
    make VARCHAR(50),
    model VARCHAR(50),
    year YEAR,
    color VARCHAR(30),
    vehicle_type VARCHAR(30),
    registration_expiry DATE,
    status ENUM('active','impounded','deregistered') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
);

-- Violation types
CREATE TABLE violation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    base_fine DECIMAL(10,2) NOT NULL DEFAULT 0,
    points INT DEFAULT 0,
    category VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Violations
CREATE TABLE violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    violation_number VARCHAR(30) NOT NULL UNIQUE,
    driver_id INT NOT NULL,
    vehicle_id INT,
    officer_id INT NOT NULL,
    violation_type_id INT NOT NULL,
    location VARCHAR(255),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    violation_date DATETIME NOT NULL,
    description TEXT,
    fine_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending','cited','paid','appealed','dismissed','overdue') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
    FOREIGN KEY (officer_id) REFERENCES officers(id),
    FOREIGN KEY (violation_type_id) REFERENCES violation_types(id)
);

-- Citations (electronic tickets)
CREATE TABLE citations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    citation_number VARCHAR(30) NOT NULL UNIQUE,
    violation_id INT NOT NULL UNIQUE,
    qr_code TEXT,
    digital_signature VARCHAR(255),
    issued_at DATETIME NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('issued','served','paid','void') DEFAULT 'issued',
    printed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (violation_id) REFERENCES violations(id) ON DELETE CASCADE
);

-- Evidence files
CREATE TABLE evidence_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    violation_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    description TEXT,
    uploaded_by INT,
    is_validated TINYINT(1) DEFAULT 0,
    validated_by INT,
    validated_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (violation_id) REFERENCES violations(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (validated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_number VARCHAR(30) NOT NULL UNIQUE,
    violation_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','card','online','check') DEFAULT 'cash',
    cashier_id INT,
    receipt_number VARCHAR(30),
    payment_date DATETIME NOT NULL,
    status ENUM('completed','pending','refunded','cancelled') DEFAULT 'completed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (violation_id) REFERENCES violations(id),
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Appeals
CREATE TABLE appeals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appeal_number VARCHAR(30) NOT NULL UNIQUE,
    violation_id INT NOT NULL,
    appellant_name VARCHAR(100) NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending','under_review','approved','denied') DEFAULT 'pending',
    filed_at DATETIME NOT NULL,
    reviewed_by INT,
    reviewed_at DATETIME,
    resolution TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (violation_id) REFERENCES violations(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','warning','alert','success') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Audit logs
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(50) NOT NULL,
    module VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- CCTV cameras
CREATE TABLE cctv_cameras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    stream_url VARCHAR(500) NOT NULL,
    connection_type ENUM('wifi','ip','bluetooth','other') DEFAULT 'wifi',
    notes TEXT,
    is_active TINYINT(1) DEFAULT 1,
    last_seen_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Password reset tokens
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Clamping requests (citizen-submitted requests for vehicle clamping)
CREATE TABLE clamping_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(30) NOT NULL UNIQUE,
    requester_name VARCHAR(100) NOT NULL,
    requester_phone VARCHAR(20),
    requester_email VARCHAR(100),
    property_address VARCHAR(255) NOT NULL,
    plate_number VARCHAR(20) NOT NULL,
    vehicle_description TEXT,
    reason TEXT NOT NULL,
    photo_path VARCHAR(500) NOT NULL,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    status ENUM('pending','approved','rejected','resolved') DEFAULT 'pending',
    assigned_officer_id INT,
    violation_id INT,
    reviewed_by INT,
    reviewed_at DATETIME,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_officer_id) REFERENCES officers(id) ON DELETE SET NULL,
    FOREIGN KEY (violation_id) REFERENCES violations(id) ON DELETE SET NULL,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed roles (see includes/permissions.php for full matrix)
INSERT INTO roles (name, description, permissions) VALUES
('administrator', 'System admin — monitor activity, manage users/roles, handle appeals', '["dashboard","reports","audit","users","roles","backup","notifications","appeals","appeals_fine","clamping","cctv","drivers_view","vehicles_view","violations_view","citations_view","payments_view","evidence_view","map_view"]'),
('supervisor', 'Enforcement + GPS + appeals with fine adjustment', '["dashboard","reports","drivers","vehicles","violations","citations","evidence","map","gps","appeals","appeals_fine","clamping"]'),
('traffic_enforcer', 'Record violations, citations, and evidence', '["dashboard","drivers","vehicles","violations","citations","evidence","map","gps","clamping"]'),
('cashier', 'Process payments and view records', '["dashboard","payments","payment_records","violations_view","citations_view","drivers_view","vehicles_view"]'),
('front_desk', 'Office search and follow-up for walk-in visitors', '["dashboard","front_desk"]'),
('citizen', 'Portal access for violators', '["portal","appeals"]');

-- Seed violation types
INSERT INTO violation_types (code, name, description, base_fine, points, category) VALUES
('SP01', 'Speeding', 'Exceeding speed limit', 1500.00, 3, 'Moving'),
('RL01', 'Red Light Violation', 'Running red traffic signal', 2000.00, 4, 'Moving'),
('PK01', 'Illegal Parking', 'Parking in prohibited area', 500.00, 1, 'Parking'),
('NL01', 'Stopping on No Loading Area', 'Stopping or parking in a designated no loading/unloading zone', 1000.00, 1, 'Parking'),
('CL01', 'Illegal Parking on Private Property', 'Vehicle parked on private property without owner consent — clamping authorized', 1500.00, 2, 'Parking'),
('DL01', 'No Valid License', 'Driving without valid license', 3000.00, 5, 'Documentation'),
('SB01', 'No Seatbelt', 'Driver/passenger without seatbelt', 500.00, 1, 'Safety'),
('PH01', 'Using Phone While Driving', 'Mobile phone use while driving', 1000.00, 2, 'Safety'),
('DR01', 'Drunk Driving', 'Driving under influence', 5000.00, 10, 'Serious'),
('WR01', 'Wrong Way', 'Driving against traffic flow', 2500.00, 4, 'Moving');

-- Default users (passwords set via install.php or fix-passwords.php)
INSERT INTO users (role_id, username, email, password, full_name, phone) VALUES
(1, 'admin', 'admin@tems.local', '$2y$10$x5F1UbnuCI0ePFaV3GdHded6.lP4nWmMT/VYVh7zubuPwvlyv6AEi', 'System Administrator', '09000000001'),
(3, 'enforcer1', 'enforcer@tems.local', '$2y$10$m845KhHTJcKFE9V39wbm6uZ9rsf2E6ZUPi1xu8JoJs2XH2qLtE.0K', 'Juan Dela Cruz', '09000000002'),
(4, 'cashier1', 'cashier@tems.local', '$2y$10$PIDVWf8TLAcVVsoFku5YhOeXrWLN3ZOo5ZtWeDGJTDQ/0yq3yOdNW', 'Maria Santos', '09000000003'),
(2, 'supervisor1', 'supervisor@tems.local', '$2y$10$oPGabSRTNmfqrhbZmC11.eF4v2J9U50y3L/I7xOKytiH4.hX8pSpa', 'Pedro Reyes', '09000000004'),
(5, 'frontdesk1', 'frontdesk@tems.local', '$2y$10$bgnnbidsVWLOHnH0094psupoz.Yb3KEiSRJ0u3eNThZN.H/pUhFgi', 'Lisa Mendoza', '09000000005');

INSERT INTO officers (user_id, badge_number, rank, station, latitude, longitude, location_accuracy, duty_status, last_location_at) VALUES
(2, 'TE-001', 'Traffic Enforcer I', 'Main Station', 14.599512, 120.984222, 25.0, 'online', NOW());

-- Sample drivers
INSERT INTO drivers (license_number, first_name, last_name, date_of_birth, address, phone, license_type, license_expiry) VALUES
('N01-12-345678', 'Roberto', 'Garcia', '1985-03-15', '123 Main St, Manila', '09171234567', 'Non-Professional', '2027-03-15'),
('N02-98-765432', 'Ana', 'Lopez', '1990-07-22', '456 Oak Ave, Quezon City', '09189876543', 'Professional', '2026-07-22');

-- Sample vehicles
INSERT INTO vehicles (plate_number, driver_id, make, model, year, color, vehicle_type, registration_expiry) VALUES
('ABC 1234', 1, 'Toyota', 'Vios', 2020, 'White', 'Sedan', '2026-12-31'),
('XYZ 5678', 2, 'Honda', 'City', 2019, 'Black', 'Sedan', '2026-06-30');
