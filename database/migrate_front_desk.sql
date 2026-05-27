-- Add Front Desk role and demo user (run once on existing databases)
USE tems_db;

INSERT INTO roles (name, description, permissions)
SELECT 'front_desk', 'Office counter — search citations and process walk-in payments',
       '["dashboard","front_desk","payments","citations"]'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'front_desk');

INSERT INTO users (role_id, username, email, password, full_name, phone)
SELECT r.id, 'frontdesk1', 'frontdesk@tems.local',
       '$2y$10$bgnnbidsVWLOHnH0094psupoz.Yb3KEiSRJ0u3eNThZN.H/pUhFgi',
       'Lisa Mendoza', '09000000005'
FROM roles r
WHERE r.name = 'front_desk'
  AND NOT EXISTS (SELECT 1 FROM users WHERE username = 'frontdesk1');

-- Then run fix-passwords.php to set password to: frontdesk123
