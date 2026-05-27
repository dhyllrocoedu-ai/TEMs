-- User account approval workflow
USE tems_db;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS account_status ENUM('pending','approved','rejected') DEFAULT 'approved' AFTER is_active;

-- Existing users are already approved
UPDATE users SET account_status = 'approved' WHERE account_status IS NULL OR account_status = 'approved';

-- Optional: index for fast pending queries
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_account_status (account_status);
