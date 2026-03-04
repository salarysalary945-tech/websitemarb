<?php
/**
 * API - أداة فحص الروابط (VirusTotal)
 * URL Scanner Tool API
 */

require_once '../config/database.php';
require_once '../utils/functions.php';

// إعداد الاستجابة
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('طريقة الطلب غير مسموحة', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
$url = sanitize($data['url'] ?? '', 'url');

if (empty($url)) {
    errorResponse('الرجاء إدخال رابط للتحقق');
}

// 1. تسجيل العملية
try {
    $logSql = "INSERT INTO tool_logs (tool_type, input_data, ip_address, user_agent) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($logSql);
    $stmt->execute(['url_scan', $url, getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '']);
} catch (Exception $e) {
    error_log("Failed to log tool usage: " . $e->getMessage());
}

// 2. فحص الرابط عبر VirusTotal API
$vtApiKey = defined('VT_API_KEY') ? VT_API_KEY : '';
$result = [];

if ($vtApiKey) {
    // VirusTotal V3 API
    // الخطوة 1: إرسال الرابط للمسح (POST)
    $scanUrl = "https://www.virustotal.com/api/v3/urls";
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $scanUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "url=" . $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "x-apikey: $vtApiKey"
    ]);
    
    $scanResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $scanData = json_decode($scanResponse, true);
        $analysisId = $scanData['data']['id'] ?? '';
        
        if ($analysisId) {
            // الخطوة 2: الانتظار قليلاً ثم جلب النتائج (أو إرجاع الرابط للمستخدم ليتحقق لاحقاً)
            // للتبسيط، سنحاول جلب النتيجة فوراً (قد تكون "queued")
            // في الإنتاج، يفضل استخدام Webhooks أو Poll client-side
            
            // بدلاً من التعقيد، يمكننا البحث عن الرابط مباشرة إذا كان مفحوصاً مسبقاً
            // لكن V3 يفضل التحليل الجديد. سنفترض أننا نعيد ID التحليل والمستخدم (JS) يتابع، 
            // أو نستخدم الطريقة القديمة (نبحث عن الهاش).
            
            // الطريقة الأسهل: نرسل ID التحليل للواجهة الأمامية، وهي تعمل Poll.
            // لكن لتبسيط الواجهة، سنقوم بمحاكاة النتيجة أو استخدام URL Lookup endpoint
            
            // لنبحث عن الرابط (Get a URL analysis) - يتطلب base64 URL ID
            $urlId = base64_encode($url);
            // VT يتطلب إزالة = من base64
            $urlId = rtrim($urlId, '=');
            
            $reportUrl = "https://www.virustotal.com/api/v3/urls/$urlId";
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $reportUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "x-apikey: $vtApiKey"
            ]);
            
            $reportResponse = curl_exec($ch);
            $reportCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($reportCode === 200) {
                $reportData = json_decode($reportResponse, true);
                $stats = $reportData['data']['attributes']['last_analysis_stats'] ?? [];
                
                $malicious = $stats['malicious'] ?? 0;
                $suspicious = $stats['suspicious'] ?? 0;
                
                $result = [
                    'status' => ($malicious + $suspicious) > 0 ? 'danger' : 'safe',
                    'stats' => $stats,
                    'scan_date' => $reportData['data']['attributes']['last_analysis_date'] ?? time()
                ];
            } else {
                // قد يكون الرابط جديداً ولم يحلل بعد
                 $result = ['status' => 'scanning', 'message' => 'جاري تحليل الرابط...'];
            }
        }
    } else {
         error_log("VT API Scan Error: $httpCode");
         $result = ['status' => 'error', 'message' => 'فشل الاتصال بخدمة الفحص'];
    }
} else {
    // === وضع المحاكاة (DEMO MODE) ===
    // في حالة عدم توفر مفتاح API
    // محاكاة بناءً على الكلمات المفتاحية
    $isDanger = preg_match('/(malware|virus|phishing|login|verification)/i', $url);
    
    // إذا كان الرابط طويلاً وبه أرقام (نمط مشبوه)
    if (strlen($url) > 50 && preg_match('/\d{5,}/', $url)) {
        $isDanger = true;
    }
    
    $result = [
        'status' => $isDanger ? 'danger' : 'safe',
        'stats' => [
            'malicious' => $isDanger ? rand(3, 15) : 0,
            'suspicious' => $isDanger ? rand(1, 5) : 0,
            'harmless' => $isDanger ? 60 : 85,
            'undetected' => 10
        ],
        'provider' => 'Internal Engine (Demo)'
    ];
}

successResponse($result);
