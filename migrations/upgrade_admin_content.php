<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config.php';
$pdo = db();

$hasColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);
foreach ([
    ['recovery_email', 'VARCHAR(190) NULL'],
    ['avatar_path', 'VARCHAR(255) NULL'],
] as [$column, $definition]) {
    $hasColumn->execute(['admins', $column]);
    if (!$hasColumn->fetchColumn()) {
        $pdo->exec("ALTER TABLE admins ADD COLUMN `$column` $definition");
    }
}

$pdo->exec("CREATE TABLE IF NOT EXISTS hero_slides (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$hasHeroColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);
foreach ([
    ['proof_value', "VARCHAR(80) NOT NULL DEFAULT '10+ years'"],
    ['proof_label', "VARCHAR(120) NOT NULL DEFAULT 'of entertainment experience'"],
] as [$column, $definition]) {
    $hasHeroColumn->execute(['hero_slides', $column]);
    if (!$hasHeroColumn->fetchColumn()) {
        $pdo->exec("ALTER TABLE hero_slides ADD COLUMN `$column` $definition");
    }
}

$pdo->exec("CREATE TABLE IF NOT EXISTS services (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$hasServiceColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);
foreach ([
    ['media_type', "ENUM('image','video') NULL"],
    ['media_path', 'VARCHAR(255) NULL'],
] as [$column, $definition]) {
    $hasServiceColumn->execute(['services', $column]);
    if (!$hasServiceColumn->fetchColumn()) {
        $pdo->exec("ALTER TABLE services ADD COLUMN `$column` $definition");
    }
}

$hasUploadColumn = $pdo->prepare(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
);
foreach ([
    ['portfolio', 'media_type', "ENUM('image','video') NOT NULL DEFAULT 'image'"],
    ['bookings', 'media_path', 'VARCHAR(255) NULL'],
] as [$table, $column, $definition]) {
    $hasUploadColumn->execute([$table, $column]);
    if (!$hasUploadColumn->fetchColumn()) {
        $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

$pdo->exec("CREATE TABLE IF NOT EXISTS service_page_media (
    page_key ENUM('dj','event') NOT NULL,
    card_key VARCHAR(64) NOT NULL,
    media_type ENUM('image','video') NOT NULL,
    media_path VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (page_key,card_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS admin_password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_password_resets_admin_created (admin_id, created_at),
    INDEX idx_admin_password_resets_expiry (expires_at),
    CONSTRAINT fk_admin_password_resets_admin
      FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS app_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    session_data MEDIUMBLOB NOT NULL,
    last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_app_sessions_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

if (!(int)$pdo->query('SELECT COUNT(*) FROM hero_slides')->fetchColumn()) {
    $pdo->prepare('INSERT INTO hero_slides
      (eyebrow,title,highlight,description,media_type,media_path,primary_label,primary_url,secondary_label,secondary_url,proof_value,proof_label,sort_order,is_active)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,1)')
      ->execute([
          'MAKE EVERY MOMENT MATTER',
          'Music. Atmosphere.',
          'Unforgettable moments.',
          'Professional DJ, wedding entertainment and event services in Addis Ababa — thoughtfully coordinated for your occasion.',
          'image',
          'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=2000&q=85',
          'Plan Your Event',
          'booking.php',
          'Explore Our Work',
          'portfolio.php',
          '10+ years',
          'of entertainment experience',
          0,
      ]);
    echo "Seeded the existing homepage hero content.\n";
}

if (!(int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn()) {
    $pdo->exec("INSERT INTO services (title,description,icon,target_url,sort_order,is_active) VALUES
      ('Professional DJ','Music selection and entertainment shaped around your guests and programme.','♫','dj-services.php',1,1),
      ('Event Decoration','Creative styling, venue decoration and stage presentation for your occasion.','✦','event-services.php',2,1),
      ('Sound & Lighting','Sound systems, stage arrangements and lighting support for your event.','◖','event-services.php#sound',3,1)");
    echo "Seeded the existing homepage service cards.\n";
}

echo "Admin content, media uploads and account schema are up to date.\n";
