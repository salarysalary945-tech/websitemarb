<?php
/**
 * اختبار اتصال قاعدة البيانات والـ API
 * Diagnostic Test Script
 */

// عدم إظهار الأخطاء
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');

$results = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
    'script_filename' => $_SERVER['SCRIPT_FILENAME'] ?? 'Unknown',
    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',
    'tests' => []
];

// اختبار 1: ملف الكونفيق
$configPath = dirname(__DIR__) . '/config/database.php';
$results['tests']['config_file_exists'] = file_exists($configPath);
if (file_exists($configPath)) {
    $results['tests']['config_readable'] = is_readable($configPath);
} else {
    $results['tests']['config_readable'] = false;
    $results['error'] = 'ملف الكونفيغ غير موجود';
    echo json_encode($results, JSON_PRETTY_PRINT);
    exit;
}

// اختبار 2: الاتصال بقاعدة البيانات
try {
    require_once $configPath;
    $results['tests']['database_connected'] = true;
    $results['tests']['database_driver'] = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
} catch (Exception $e) {
    $results['tests']['database_connected'] = false;
    $results['tests']['database_error'] = $e->getMessage();
    $results['error'] = 'فشل الاتصال بقاعدة البيانات';
    echo json_encode($results, JSON_PRETTY_PRINT);
    exit;
}

// اختبار 3: وجود جدول reports
try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'reports'");
    $tableExists = $checkTable->rowCount() > 0;
    $results['tests']['reports_table_exists'] = $tableExists;
    
    if ($tableExists) {
        // جلب بعض البيانات من الجدول
        $count = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
        $results['tests']['reports_count'] = $count;
        
        // عرض هيكل الجدول
        $columns = $pdo->query("DESCRIBE reports")->fetchAll(PDO::FETCH_ASSOC);
        $results['tests']['reports_columns'] = array_column($columns, 'Field');
    }
} catch (Exception $e) {
    $results['tests']['reports_table_error'] = $e->getMessage();
    $results['error'] = 'خطأ في جدول البلاغات';
}

// اختبار 4: اختبار إنشاء بلاغ
if ($tableExists && $results['tests']['database_connected']) {
    try {
        // إنشاء بلاغ اختبار
        $testReportNumber = 'TEST-' . time();
        $stmt = $pdo->prepare("INSERT INTO reports (type, category, name, email, phone, location, subject, message, priority, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'low', 'pending', NOW())");
        $testResult = $stmt->execute(['report', 'test', 'Test User', 'test@example.com', '123456789', 'Test Location', 'Test Subject', 'Test Message']);
        
        if ($testResult) {
            $testId = $pdo->lastInsertId();
            $results['tests']['test_report_created'] = true;
            $results['tests']['test_report_id'] = $testId;
            
            // حذف البلاغ الاختباري
            $pdo->exec("DELETE FROM reports WHERE id = $testId");
            $results['tests']['test_report_deleted'] = true;
        } else {
            $results['tests']['test_report_created'] = false;
        }
    } catch (Exception $e) {
        $results['tests']['test_report_error'] = $e->getMessage();
        $results['error'] = 'فشل إنشاء بلاغ اختبار';
    }
}

// اختبار 5: ملف auth_middleware
$authPath = dirname(__DIR__) . '/utils/auth_middleware.php';
$results['tests']['auth_middleware_exists'] = file_exists($authPath);

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
