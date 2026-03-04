<?php
/**
 * API - أداة معلوماتي (IP Info)
 * Server-side proxy to fetch IP info securely and reliably.
 */

require_once '../config/database.php';
require_once '../utils/functions.php';

// إعداد الاستجابة
header('Content-Type: application/json; charset=utf-8');

// 1. الحصول على IP المستخدم
$userIp = getClientIP();

// 2. تسجيل العملية
try {
    $logSql = "INSERT INTO tool_logs (tool_type, input_data, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($logSql);
    // نسجل فقط أن المستخدم طلب معلوماته
    $stmt->execute(['ip_info_check', $userIp, $userIp, $_SERVER['HTTP_USER_AGENT'] ?? '']);
} catch (Exception $e) {
    error_log("Failed to log tool usage: " . $e->getMessage());
}

// 3. جلب المعلومات من خدمة خارجية (Server-Side)
// نستخدم ip-api.com (مجاني للاستخدام غير التجاري، ولا يتطلب مفتاح API للطلبات المحدودة)
// في بيئة الإنتاج يفضل استخدام خدمة مدفوعة أو مفتاح API لضمان الاستمرارية
$apiUrl = "http://ip-api.com/json/{$userIp}?fields=status,message,country,countryCode,regionName,city,zip,lat,lon,timezone,isp,org,as,query";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && $response) {
    $data = json_decode($response, true);
    if (isset($data['status']) && $data['status'] === 'success') {
        successResponse([
            'ip' => $data['query'], // IP المعادة من المصدر للتأكد
            'country_name' => $data['country'],
            'city' => $data['city'],
            'region' => $data['regionName'],
            'isp' => $data['isp'] . ' / ' . $data['org'],
            'lat' => $data['lat'],
            'lon' => $data['lon']
        ]);
    } else {
        // فشل جلب المعلومات التفصيلية، نعيد IP فقط
        successResponse([
            'ip' => $userIp,
            'country_name' => 'غير معروف (فشل المصدر)',
            'isp' => 'غير معروف'
        ]);
    }
} else {
    // فشل الاتصال بالخدمة الخارجية
    successResponse([
        'ip' => $userIp,
        'country_name' => 'غير متاح حالياً',
        'isp' => 'غير متاح حالياً'
    ]);
}
