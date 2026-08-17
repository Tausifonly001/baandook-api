<?php

namespace Database\Migrations;

use App\Helpers\Database;

class CreateMobileTokensTable
{
    public function up(): void
    {
        $db = Database::getInstance();
        $db->exec("
            CREATE TABLE IF NOT EXISTS mobile_tokens (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                refresh_token VARCHAR(255) NOT NULL UNIQUE,
                fcm_token VARCHAR(255) DEFAULT NULL,
                device_info JSON DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                expires_at DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                revoked_at DATETIME DEFAULT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_refresh_token (refresh_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS mobile_push_tokens (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                fcm_token VARCHAR(255) NOT NULL,
                device_id VARCHAR(255) DEFAULT NULL,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user_id (user_id),
                INDEX idx_fcm_token (fcm_token),
                UNIQUE KEY unique_user_token (user_id, fcm_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        echo "Mobile tokens tables created successfully.\n";
    }

    public function down(): void
    {
        $db = Database::getInstance();
        $db->exec("DROP TABLE IF EXISTS mobile_push_tokens");
        $db->exec("DROP TABLE IF EXISTS mobile_tokens");
        echo "Mobile tokens tables dropped.\n";
    }
}
