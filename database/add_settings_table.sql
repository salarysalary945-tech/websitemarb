-- إضافة جدول الإعدادات إلى قاعدة البيانات الموجودة
-- Aman Yemen - Settings Table Addition

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- إنشاء جدول الإعدادات
CREATE TABLE IF NOT EXISTS `settings` (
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

-- حذف الإعدادات الموجودة لإضافة الجديدة
TRUNCATE TABLE `settings`;

-- إدخال الإعدادات الافتراضية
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
('allowed_file_types', 'jpg,jpeg,png,gif,pdf,doc,docx', 'string', 'أنواع الملفات المسموحة', 'system', 0);
