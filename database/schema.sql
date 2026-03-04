-- Aman Yemen DB Schema (MariaDB/MySQL)
-- Charset: utf8mb4

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;
SET UNIQUE_CHECKS = 0;

-- =========================================================
-- DROP TABLES (Child tables first for safety)
-- =========================================================
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `news`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `visitor_logs`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- =========================================================
-- USERS
-- =========================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NULL,
  `full_name` VARCHAR(150) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','editor','user') NOT NULL DEFAULT 'admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(255) DEFAULT NULL,
  `token_expires` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Users';

-- =========================================================
-- LOGIN ATTEMPTS (Rate limiting / audit)
-- =========================================================
CREATE TABLE `login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_ip_user_time` (`ip`, `username`, `attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip`, `attempted_at`),
  KEY `idx_login_attempts_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Login attempts for rate limiting';

-- =========================================================
-- CATEGORIES
-- =========================================================
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'اسم التصنيف',
  `slug` VARCHAR(100) NOT NULL COMMENT 'رابط التصنيف',
  `type` ENUM('news','protection','tools','general') NOT NULL DEFAULT 'news' COMMENT 'نوع التصنيف',
  `description` TEXT NULL COMMENT 'وصف التصنيف',
  `icon` VARCHAR(50) NOT NULL DEFAULT 'folder' COMMENT 'أيقونة التصنيف',
  `color` VARCHAR(7) NOT NULL DEFAULT '#0F4C81' COMMENT 'لون التصنيف',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'ترتيب العرض',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'حالة التصنيف',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_type` (`type`),
  KEY `idx_categories_active` (`is_active`),
  KEY `idx_categories_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='تصنيفات المحتوى';

-- =========================================================
-- NEWS
-- =========================================================
CREATE TABLE `news` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NULL COMMENT 'معرف التصنيف',
  `title` VARCHAR(200) NOT NULL COMMENT 'عنوان الخبر',
  `slug` VARCHAR(200) NOT NULL COMMENT 'رابط الخبر',
  `summary` TEXT NULL COMMENT 'ملخص الخبر',
  `content` LONGTEXT NOT NULL COMMENT 'محتوى الخبر الكامل',
  `image` VARCHAR(255) NULL COMMENT 'اسم ملف الصورة',
  `author` VARCHAR(100) NOT NULL DEFAULT 'أمان اليمن' COMMENT 'اسم الكاتب',
  `source` VARCHAR(200) NULL COMMENT 'المصدر',
  `tags` VARCHAR(255) NULL COMMENT 'الكلمات المفتاحية',
  `views` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'عدد المشاهدات',
  `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft' COMMENT 'حالة النشر',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'خبر مميز',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'خبر مثبت',
  `created_by` INT UNSIGNED NULL COMMENT 'معرف المستخدم الذي أنشأ الخبر',
  `published_at` DATETIME NULL COMMENT 'تاريخ النشر',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_news_slug` (`slug`),
  KEY `idx_news_category` (`category_id`),
  KEY `idx_news_status` (`status`),
  KEY `idx_news_created_at` (`created_at`),
  KEY `idx_news_views` (`views`),
  KEY `idx_news_featured` (`is_featured`),
  KEY `idx_news_pinned` (`is_pinned`),
  CONSTRAINT `fk_news_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_news_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='الأخبار والتحذيرات';

-- =========================================================
-- REPORTS
-- =========================================================
CREATE TABLE `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('report','inquiry') NOT NULL COMMENT 'نوع البلاغ (بلاغ/استفسار)',
  `category` VARCHAR(50) NULL COMMENT 'فئة البلاغ',
  `name` VARCHAR(100) NOT NULL COMMENT 'اسم المُبلِّغ',
  `email` VARCHAR(100) NULL COMMENT 'بريد المُبلِّغ',
  `phone` VARCHAR(20) NULL COMMENT 'هاتف المُبلِّغ',
  `organization` VARCHAR(100) NULL COMMENT 'المؤسسة/الجهة',
  `location` VARCHAR(100) NULL COMMENT 'الموقع/المدينة',
  `subject` VARCHAR(200) NOT NULL COMMENT 'موضوع البلاغ',
  `message` TEXT NOT NULL COMMENT 'محتوى البلاغ',
  `priority` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium' COMMENT 'الأولوية',
  `status` ENUM('pending','in_progress','resolved','closed') NOT NULL DEFAULT 'pending' COMMENT 'الحالة',
  `admin_response` TEXT NULL COMMENT 'رد المشرف',
  `responded_by` INT UNSIGNED NULL COMMENT 'معرف المشرف الذي رد',
  `responded_at` DATETIME NULL COMMENT 'تاريخ الرد',
  `attachments` JSON NULL COMMENT 'المرفقات (إن وجدت)',
  `ip_address` VARCHAR(45) NULL COMMENT 'عنوان IP',
  `user_agent` TEXT NULL COMMENT 'معلومات المتصفح',
  `notes` TEXT NULL COMMENT 'ملاحظات داخلية',
  `created_by` INT UNSIGNED NULL COMMENT 'المستخدم الذي أنشأ البلاغ (إذا كان مسجلاً)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
  PRIMARY KEY (`id`),
  KEY `idx_reports_type` (`type`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_priority` (`priority`),
  KEY `idx_reports_email` (`email`),
  KEY `idx_reports_created_at` (`created_at`),
  KEY `idx_reports_responded_at` (`responded_at`),
  CONSTRAINT `fk_reports_responder` FOREIGN KEY (`responded_by`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='البلاغات والاستفسارات';

-- =========================================================
-- SETTINGS
-- =========================================================
CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL COMMENT 'مفتاح الإعداد',
  `setting_value` TEXT NULL COMMENT 'قيمة الإعداد',
  `setting_type` ENUM('string','integer','boolean','json','array') NOT NULL DEFAULT 'string' COMMENT 'نوع القيمة',
  `description` VARCHAR(255) NULL COMMENT 'وصف الإعداد',
  `category` VARCHAR(50) NOT NULL DEFAULT 'general' COMMENT 'تصنيف الإعداد',
  `is_public` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'هل هو إعداد عام',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'تاريخ الإنشاء',
  `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'تاريخ التحديث',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_settings_key` (`setting_key`),
  KEY `idx_settings_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='إعدادات الموقع';

-- =========================================================
-- VISITOR LOGS
-- =========================================================
CREATE TABLE `visitor_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `visit_date` DATE NOT NULL,
  `user_agent` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_visitor_date` (`ip_address`, `visit_date`),
  KEY `idx_visit_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='سجل الزيارات اليومية';

-- =========================================================
-- DEFAULT SETTINGS
-- =========================================================
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`, `category`, `is_public`) VALUES
('site_name', 'سد مأرب الرقمي', 'string', 'اسم الموقع', 'general', 1),
('site_tagline', 'المنصة الوطنية للتوعية السيبرانية', 'string', 'شعار الموقع', 'general', 1),
('site_description', 'منصة وطنية شاملة للتوعية بالأمن السيبراني، مخصصة لخدمة المجتمع اليمني وحمايته من التهديدات الإلكترونية', 'string', 'وصف الموقع', 'seo', 1),
('site_keywords', 'الأمن السيبراني, اليمن, حماية البيانات, التوعية الأمنية, الأمن الرقمي, التهديدات الإلكترونية', 'string', 'الكلمات المفتاحية', 'seo', 1),
('site_url', 'https://marp-cert.gov.ye', 'string', 'رابط الموقع', 'general', 1),
('site_email', 'security@marp-cert.gov.ye', 'string', 'البريد الإلكتروني', 'contact', 1),
('hotline_phone', '123', 'string', 'الخط الساخن', 'contact', 1),
('facebook_url', 'https://facebook.com/Marb', 'string', 'رابط فيسبوك', 'social', 1),
('twitter_url', '', 'string', 'رابط تويتر', 'social', 1),
('telegram_url', '', 'string', 'رابط تيليجرام', 'social', 1),
('youtube_url', '', 'string', 'رابط يوتيوب', 'social', 1),
('maintenance_mode', '0', 'boolean', 'وضع الصيانة', 'system', 0),
('registration_enabled', '0', 'boolean', 'السماح بالتسجيل', 'system', 0),
('default_language', 'ar', 'string', 'اللغة الافتراضية', 'general', 1),
('timezone', 'Asia/Aden', 'string', 'المنطقة الزمنية', 'general', 1),
('date_format', 'Y-m-d', 'string', 'صيغة التاريخ', 'general', 1),
('time_format', 'H:i', 'string', 'صيغة الوقت', 'general', 1),
('records_per_page', '10', 'integer', 'السجلات في الصفحة', 'system', 0),
('max_upload_size', '10485760', 'integer', 'أقصى حجم للرفع بالبايت', 'system', 0),
('allowed_file_types', 'jpg,jpeg,png,gif,pdf,doc,docx', 'string', 'أنواع الملفات المسموحة', 'system', 0),
('visitor_count_offset', '25432', 'integer', 'إزاحة عدد الزوار التاريخي', 'general', 1)
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- =========================================================
-- DEFAULT DATA (Categories)
-- =========================================================
INSERT INTO `categories` (`name`,`slug`,`type`,`description`,`icon`,`color`,`sort_order`,`is_active`)
SELECT 'تحذيرات', 'warnings', 'news', 'تصنيفات التحذيرات', 'triangle-exclamation', '#E63946', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `slug`='warnings');

INSERT INTO `categories` (`name`,`slug`,`type`,`description`,`icon`,`color`,`sort_order`,`is_active`)
SELECT 'أخبار', 'news', 'news', 'تصنيفات الأخبار', 'newspaper', '#0F4C81', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `slug`='news');

-- =========================================================
-- DEFAULT ADMIN USER (admin / Admin@123)
-- IMPORTANT: password_hash generated by PHP password_hash()
-- =========================================================
-- This hash corresponds to Admin@123. If you change the password, regenerate it with password_hash().
INSERT INTO `users` (`username`,`email`,`full_name`,`password_hash`,`role`,`is_active`)
SELECT 'admin', 'admin@example.com', 'Administrator',
'$2y$10$8.iaqIVP9JiqMaYwX/6cpefT0olmoxkV2oBRSEqMI7zx.M9HUnbIm',
'admin', 1
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `username`='admin');

SET FOREIGN_KEY_CHECKS = 1;
SET UNIQUE_CHECKS = 1;
