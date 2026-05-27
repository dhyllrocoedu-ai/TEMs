-- Run once if database already exists (phpMyAdmin or MySQL CLI)
USE tems_db;

ALTER TABLE officers ADD COLUMN latitude DECIMAL(10,8) NULL;
ALTER TABLE officers ADD COLUMN longitude DECIMAL(11,8) NULL;
ALTER TABLE officers ADD COLUMN location_accuracy DECIMAL(8,2) NULL;
ALTER TABLE officers ADD COLUMN duty_status ENUM('online','offline','break') DEFAULT 'offline';
ALTER TABLE officers ADD COLUMN last_location_at DATETIME NULL;

-- Ignore errors if columns already exist, then run the UPDATE below:
UPDATE officers SET
    latitude = 14.599512,
    longitude = 120.984222,
    location_accuracy = 25,
    duty_status = 'online',
    last_location_at = NOW()
WHERE badge_number = 'TE-001' AND (latitude IS NULL OR latitude = 0);
