CREATE DATABASE IF NOT EXISTS sam_zee_events CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sam_zee_events;

CREATE TABLE admins (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 recovery_email VARCHAR(190) NULL,
 avatar_path VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE bookings (
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(150) NOT NULL,
 phone VARCHAR(40) NOT NULL,
 email VARCHAR(160) NULL,
 event_type VARCHAR(100) NOT NULL,
 event_date DATE NULL,
 venue VARCHAR(255) NULL,
 guest_count INT NULL,
 services TEXT,
 budget VARCHAR(100) NULL,
 message TEXT NULL,
 media_path VARCHAR(255) NULL,
 status ENUM('New','Contacted','Confirmed','Completed','Cancelled') DEFAULT 'New',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE portfolio (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 category VARCHAR(100) NOT NULL,
 description TEXT,
 image VARCHAR(255) NOT NULL,
 media_type ENUM('image','video') NOT NULL DEFAULT 'image',
 featured TINYINT(1) DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE hero_slides (
 id INT AUTO_INCREMENT PRIMARY KEY,
 eyebrow VARCHAR(120) NOT NULL,
 title VARCHAR(180) NOT NULL,
 highlight VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 media_type ENUM('image','video') NOT NULL,
 media_path VARCHAR(255) NOT NULL,
 primary_label VARCHAR(80) NOT NULL DEFAULT 'Plan Your Event',
 primary_url VARCHAR(255) NOT NULL DEFAULT 'booking.php',
 secondary_label VARCHAR(80) NOT NULL DEFAULT 'Explore Our Work',
 secondary_url VARCHAR(255) NOT NULL DEFAULT 'portfolio.php',
 proof_value VARCHAR(80) NOT NULL DEFAULT '10+ years',
 proof_label VARCHAR(120) NOT NULL DEFAULT 'of entertainment experience',
 sort_order INT NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE services (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 icon VARCHAR(16) NOT NULL DEFAULT '✦',
 target_url VARCHAR(255) NOT NULL DEFAULT 'booking.php',
 sort_order INT NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 media_type ENUM('image','video') NULL,
 media_path VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE service_page_media (
 page_key ENUM('dj','event') NOT NULL,
 card_key VARCHAR(64) NOT NULL,
 media_type ENUM('image','video') NOT NULL,
 media_path VARCHAR(255) NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (page_key,card_key)
);

CREATE TABLE admin_password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 admin_id INT NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_admin_password_resets_admin_created (admin_id, created_at),
 INDEX idx_admin_password_resets_expiry (expires_at),
 CONSTRAINT fk_admin_password_resets_admin
   FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
);

CREATE TABLE settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT
);

CREATE TABLE app_sessions (
 session_id VARCHAR(128) PRIMARY KEY,
 session_data MEDIUMBLOB NOT NULL,
 last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_app_sessions_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO hero_slides(eyebrow,title,highlight,description,media_type,media_path,primary_label,primary_url,secondary_label,secondary_url,proof_value,proof_label,sort_order,is_active) VALUES
('MAKE EVERY MOMENT MATTER','Music. Atmosphere.','Unforgettable moments.','Professional DJ, wedding entertainment and event services in Addis Ababa — thoughtfully coordinated for your occasion.','image','https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=2000&q=85','Plan Your Event','booking.php','Explore Our Work','portfolio.php','10+ years','of entertainment experience',0,1);

INSERT INTO services(title,description,icon,target_url,sort_order,is_active) VALUES
('Professional DJ','Music selection and entertainment shaped around your guests and programme.','♫','dj-services.php',1,1),
('Event Decoration','Creative styling, venue decoration and stage presentation for your occasion.','✦','event-services.php',2,1),
('Sound & Lighting','Sound systems, stage arrangements and lighting support for your event.','◖','event-services.php#sound',3,1);

INSERT INTO settings(setting_key,setting_value) VALUES
('phone_primary','0911122654'),('phone_secondary','0969000006'),
('email','samuelzekariyas3@gmail.com'),('address','Bole, Addis Ababa, Ethiopia'),
('instagram','https://instagram.com/dj_sam_zee_wedding_events'),
('tiktok','https://tiktok.com/@djsamzee16'),('telegram','https://t.me/Dj_sam_16'),
('website_visits','0');
