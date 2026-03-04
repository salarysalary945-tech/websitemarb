<?php
/**
 * API - أداة فحص تسريب البيانات
 * Data Breach Check Tool API
 */

require_once '../config/database.php';
require_once '../utils/functions.php';

// إعداد الاستجابة
header('Content-Type: application/json; charset=utf-8');

// التحقق من طريقة الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('طريقة الطلب غير مسموحة', 405);
}

// استلام البيانات
$data = json_decode(file_get_contents('php://input'), true);
$query = sanitize($data['query'] ?? '', 'string');
$type = sanitize($data['type'] ?? 'email', 'string'); // email, phone

if (empty($query)) {
    errorResponse('الرجاء إدخال بيانات للبحث');
}

// 1. تسجيل عملية البحث (كما طلب المستخدم لأسباب أمنية)
try {
    $logSql = "INSERT INTO tool_logs (tool_type, input_data, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($logSql);

    // تنويه: في بيئة إنتاجية حقيقية، قد يتم تشفير البيانات الحساسة قبل تخزينها
    if ($type === 'password') {
        // لا نسجل كلمة المرور أبداً!
        $stmt->execute(['breach_check_password', 'HIDDEN_FOR_SECURITY', getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
    } else {
        $stmt->execute(['breach_check_' . $type, $query, getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
    }
} catch (Exception $e) {
    // نتابع حتى لو فشل السجل لتجنب توقف الخدمة
    error_log("Failed to log tool usage: " . $e->getMessage());
}

// 2. التحقق من التنسيق
if ($type === 'email' && !isValidEmail($query)) {
    errorResponse('البريد الإلكتروني غير صالح');
}

// 3. الاتصال بـ API خارجي
$breaches = [];
$pwnedCount = 0;

if ($type === 'password') {
    // فحص كلمة المرور (k-anonymity)
    $sha1 = strtoupper(sha1($query));
    $prefix = substr($sha1, 0, 5);
    $suffix = substr($sha1, 5);

    $url = "https://api.pwnedpasswords.com/range/" . $prefix;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'SadMarebDigital-CyberAwareness'); // مطلوب من HIBP

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $lines = explode("\r\n", $response);
        foreach ($lines as $line) {
            $parts = explode(':', $line);
            if (count($parts) === 2 && $parts[0] === $suffix) {
                $pwnedCount = (int) $parts[1];
                break;
            }
        }
    }

    // تنسيق النتيجة لتوحيد الواجهة
    if ($pwnedCount > 0) {
        $breaches = [['Name' => 'PwnedPassword', 'Count' => $pwnedCount]];
    }

} else {
    // فحص البريد/الهاتف (يتطلب مفتاح API)
    $hibpApiKey = defined('HIBP_API_KEY') ? HIBP_API_KEY : '';
    $breaches = [];

    if ($hibpApiKey) {
        // تنفيذ الاتصال الحقيقي بـ HIBP API
        $url = "https://haveibeenpwned.com/api/v3/breachedaccount/" . urlencode($query) . "?truncateResponse=false";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "hibp-api-key: $hibpApiKey",
            "user-agent: SadMarebDigital-CyberAwareness"
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            $breaches = json_decode($response, true);
        } elseif ($httpCode === 404) {
            // لا توجد تسريبات
            $breaches = [];
        } else {
            // خطأ آخر (401, 429, etc)
            // يمكننا إرجاع خطأ أو مصفوفة فارغة مؤقتاً
            error_log("HIBP API Error: $httpCode");
        }
    } else {
        // === وضع المحاكاة (DEMO MODE) ===
        // للتوضيح فقط لأننا لا نملك مفتاح API حالياً
        // إذا كان البريد يحتوي على "breach" أو "test"، نعيد نتائج وهمية للتجربة
        if (stripos($query, 'test') !== false || stripos($query, 'pwned') !== false) {
            $breaches = [
                [
                    'Name' => 'Adobe',
                    'Title' => 'Adobe',
                    'Domain' => 'adobe.com',
                    'BreachDate' => '2013-10-04',
                    'Description' => 'In October 2013, 153 million Adobe accounts were breached. The data contained internal ID, username, email, formatted password and password hint.',
                    'DataClasses' => ['Email addresses', 'Password hints', 'Passwords', 'Usernames']
                ],
                [
                    'Name' => 'LinkedIn',
                    'Title' => 'LinkedIn',
                    'Domain' => 'linkedin.com',
                    'BreachDate' => '2012-05-05',
                    'Description' => 'In 2012, LinkedIn was hacked and 6.5 million password hashes were posted to a Russian hacker forum.',
                    'DataClasses' => ['Email addresses', 'Passwords']
                ]
            ];
        }
    }
}

// 4. تحليل النتائج وتقديم النصائح
$riskLevel = empty($breaches) ? 'safe' : 'danger';
$advice = [];

if (!empty($breaches)) {
    $advice[] = "تغيير كلمة المرور فوراً للحسابات المتأثرة.";
    $advice[] = "تفعيل المصادقة الثنائية (2FA) حيثما أمكن.";
    $advice[] = "الحذر من رسائل التصيد التي قد تستغل هذه المعلومات.";

    // فحص أنواع البيانات المسربة لتقديم نصائح أدق
    $allDataClasses = [];
    foreach ($breaches as $b) {
        if (isset($b['DataClasses'])) {
            $allDataClasses = array_merge($allDataClasses, $b['DataClasses']);
        }
    }
    $allDataClasses = array_unique($allDataClasses);

    if (in_array('Phone numbers', $allDataClasses)) {
        $advice[] = "بما أن رقم هاتفك مسرب، كن حذراً من هجمات تبديل الشريحة (SIM Swapping) والرسائل النصية الاحتيالية.";
    }
}

successResponse([
    'query' => $query,
    'found' => !empty($breaches),
    'count' => count($breaches),
    'breaches' => $breaches,
    'risk_level' => $riskLevel,
    'advice' => $advice
]);
