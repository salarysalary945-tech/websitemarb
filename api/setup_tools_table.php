<?php
require_once '../config/database.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS tool_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tool_type VARCHAR(50) NOT NULL,
        input_data TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $conn->exec($sql);
    echo "Table tool_logs created successfully (or already exists).";
} catch(PDOException $e) {
    echo "Error creating table: " . $e->getMessage();
}
