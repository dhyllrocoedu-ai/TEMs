-- CCTV cameras table for live monitoring
USE tems_db;

CREATE TABLE IF NOT EXISTS cctv_cameras (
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

