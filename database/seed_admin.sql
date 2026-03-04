-- =====================================================================
-- مستخدم افتراضي للوحة التحكم (Admin)
-- Username: admin
-- Password: Admin@123
-- =====================================================================
INSERT INTO users (username, password_hash, email, full_name, role, is_active, created_at)
SELECT 'admin', '$2y$10$MTzRLsef/S15soTPiZc1.uKy5.SCtdKiVJxiviNycb5BL6PIm7Q5m', 'admin@example.com', 'Administrator', 'admin', 1, NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');
