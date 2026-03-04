<?php
/**
 * API - أداة فحص الملفات (عن طريق الهاش)
 * File Scanner Tool API (Hash-based)
 */

require_once '../config/database.php';
require_once '../utils/functions.php';

// إعداد الاستجابة
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('طريقة الطلب غير مسموحة', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$hash = sanitize($data['hash'] ?? '', 'alphanum');

if (empty($hash) || strlen($hash) !== 64) {
    errorResponse('الهاش غير صالح. يجب إرسال SHA-256 hash valid.');
}

// 1. تسجيل العملية
try {
    $logSql = "INSERT INTO tool_logs (tool_type, input_data, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($logSql);
    $stmt->execute(['file_scan_hash', $hash, getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
} catch (Exception $e) {
    error_log("Failed to log tool usage: " . $e->getMessage());
}

// 2. فحص الهاش عبر VirusTotal API
$vtApiKey = defined('VT_API_KEY') ? VT_API_KEY : '';
$result = [];

if ($vtApiKey) {
    // VirusTotal V3 API - File Report
    $url = "https://www.virustotal.com/api/v3/files/" . $hash;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "x-apikey: $vtApiKey"
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $reportData = json_decode($response, true);
        $stats = $reportData['data']['attributes']['last_analysis_stats'] ?? [];
        $names = $reportData['data']['attributes']['names'] ?? [];
        
        $malicious = $stats['malicious'] ?? 0;
        $suspicious = $stats['suspicious'] ?? 0;
        
        $result = [
            'status' => ($malicious + $suspicious) > 0 ? 'danger' : 'safe',
            'found' => true,
            'stats' => $stats,
            'filename_guess' => !empty($names) ? $names[0] : 'غير معروف',
            'scan_date' => $reportData['data']['attributes']['last_analysis_date'] ?? time()
        ];
    } elseif ($httpCode === 404) {
        // الهاش غير موجود في فايروس توتال
        // هذا يعني أن الملف إما جديد كلياً أو لم يفحصه أحد من قبل
        // بما أننا لا نرفع الملفات للحفاظ على الخصوصية وحماية السيرفر، سنخبر المستخدم بذلك
        $result = [
            'status' => 'unknown',
            'found' => false,
            'message' => 'هذا الملف لم يتم فحصه من قبل في VirusTotal.',
            'advice' => 'بما أننا لا نقوم برفع ملفاتك للحفاظ على خصوصيتك، لا يمكننا فحص محتواه الجديد. كن حذراً إذا كان المصدر غير موثوق.'
        ];
    } else {
         error_log("VT API File Scan Error: $httpCode");
         $result = ['status' => 'error', 'message' => 'فشل الاتصال بخدمة الفحص'];
    }
} else {
    // === وضع المحاكاة (DEMO MODE) ===
    // محاكاة لغرض العرض
    // نستخدم آخر حرفين من الهاش لتحديد النتيجة العشوائية
    $lastChar = substr($hash, -1);
    $isDanger = is_numeric($lastChar) && $lastChar > 7; // احتمال 20%
    
    if ($hash === 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855') { 
        // هاش لملف فارغ
        $result = ['status' => 'safe', 'found' => true, 'stats' => ['malicious'=>0], 'filename_guess'=>'Empty File']; 
    } else {
        $result = [
            'status' => $isDanger ? 'danger' : 'safe',
            'found' => true,
            'stats' => [
                'malicious' => $isDanger ? rand(5, 20) : 0,
                'suspicious' => $isDanger ? rand(1, 3) : 0,
                'harmless' => 60,
                'undetected' => 10
            ],
            'filename_guess' => 'example_file.exe',
            'provider' => 'Internal Engine (Demo)'
        ];
    }
}

successResponse($result);
