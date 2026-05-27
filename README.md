# Traffic Enforcement Management System (TEMS)

A web-based PHP application for managing traffic violations, offenders, vehicles, payments, reports, and enforcement operations.

## Requirements

- XAMPP (Apache + MySQL + PHP 8.0+)
- Web browser

## Installation

1. Place this folder in `C:\xampp\htdocs\TEMs`
2. Start **Apache** and **MySQL** in XAMPP Control Panel
3. Open **http://localhost/TEMs/install.php** and click **Install Database**
4. Log in at **http://localhost/TEMs/**

## Default Accounts

| Role | Username | Password |
|------|----------|----------|
| Administrator | admin | admin123 |
| Traffic Enforcer | enforcer1 | enforcer123 |
| Cashier | cashier1 | cashier123 |
| Supervisor | supervisor1 | super123 |

## Modules

| # | Module | Description |
|---|--------|-------------|
| 1 | Login & Authentication | Secure login, RBAC, password recovery, audit logging |
| 2 | Dashboard | Statistics, charts, recent violations |
| 3 | Driver Management | CRUD, violation history |
| 4 | Vehicle Management | Plate, owner, registration |
| 5 | Violation Management | Record violations, GPS, auto-fine |
| 6 | Electronic Ticketing | Citations, QR codes, digital signatures, print |
| 7 | Evidence Management | Upload/validate images, PDF, video |
| 8 | Payment Management | Process fines, official receipts |
| 9 | Appeal Management | Citizen appeals, supervisor review |
| 10 | Reports & Analytics | Violation/revenue/officer reports |
| 11 | Notifications | System alerts and reminders |
| 12 | Map/GPS | Leaflet map, violation hotspots |
| 13 | Audit Logs | Activity tracking |
| 14 | Backup & Restore | MySQL dump backups |
| 15 | Citizen Portal | Public lookup and appeal filing |

## Main Workflow

1. Officer logs in
2. Searches driver/vehicle records
3. Records traffic violation (GPS optional)
4. Uploads evidence
5. System generates electronic citation with QR code
6. Fine computed from violation type
7. Cashier processes payment and prints receipt
8. Reports and dashboard update automatically

## Configuration

Edit `config/database.php` for MySQL credentials.

## Technology Stack

- **Frontend:** HTML, CSS, Bootstrap 5, JavaScript, Chart.js, Leaflet
- **Backend:** PHP (PDO)
- **Database:** MySQL

## Security Features

- Password hashing (`password_hash`)
- Prepared statements (SQL injection protection)
- Session timeout (1 hour)
- File upload validation
- Audit logging
- Upload directory PHP execution blocked

## License

Educational / project use.
