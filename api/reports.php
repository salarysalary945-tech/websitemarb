<?php
/**
 * واجهة برمجة التطبيقات (API) - نظام البلاغات
 * Yemen Aman Reports API - Secured Version
 * 
 * هذه الوحدة تتعامل مع عمليات البلاغات السيبرانية
 */

// إعدادات الأمان للإنتاج
error_reporting(0);
ini_set('display_errors', 0);

// تنظيف أي إخراج سابق
while (ob_get_level()) {
    ob_end_clean();
}

// تعيين نوع المحتوى JSON
header('Content-Type: application/json; charset=utf-8');

// تحميل ملفات الإعدادات والوظائف
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/utils/functions.php';

// دالة إرسال الاستجابة (مغلفة للدالة الموجودة في functions.php إذا لم تكن موجودة)
if (!function_exists('sendApiResponse')) {
    function sendApiResponse($success, $message, $data = null, $statusCode = 200)
    {
        if (function_exists('sendResponse')) {
            // استخدام دالة sendResponse من utils/functions.php
            // نمرر null للبيانات إذا لم تكن ناجحة، لأن sendResponse تتوقع (data, status, message, code)
            sendResponse(
                $success ? $data : null,
                $success ? 'success' : 'error',
                $message,
                $statusCode
            );
        } else {
            // استخدام التنفيذ المحلي كاحتياطي
            http_response_code($statusCode);
            $response = [
                'success' => $success,
                'message' => $message
            ];
            if ($data !== null) {
                $response['data'] = $data;
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

// الحصول على قائمة أنواع البلاغات
function getReportTypes()
{
    return ['phishing', 'account_hack', 'financial_fraud', 'harmful_content', 'child_safety', 'cyberbullying', 'malware', 'unauthorized_access', 'data_breach', 'general_inquiry'];
}

// الحصول على اسم نوع البلاغ
function getReportTypeLabel($type)
{
    $labels = [
        'phishing' => 'تصيد واحتيال',
        'account_hack' => 'اختراق حسابات',
        'financial_fraud' => 'احتيال مالي',
        'harmful_content' => 'محتوى ضار',
        'child_safety' => 'سلامة الأطفال',
        'cyberbullying' => 'التنمر الإلكتروني',
        'malware' => 'برامج خبيثة',
        'unauthorized_access' => 'وصول غير مصرح به',
        'data_breach' => 'تسريب بيانات',
        'general_inquiry' => 'استفسار عام'
    ];
    return $labels[$type] ?? $type;
}

// تحديد أولوية البلاغ
function determinePriority($reportType)
{
    $highPriority = ['child_safety', 'data_breach', 'financial_fraud'];
    $mediumPriority = ['account_hack', 'unauthorized_access', 'malware'];

    if (in_array($reportType, $highPriority))
        return 'high';
    if (in_array($reportType, $mediumPriority))
        return 'medium';
    return 'low';
}

// ============================================
// بدء التنفيذ
// ============================================

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// التحقق من وجود جدول reports
try {
    $checkTable = $pdo->query("SHOW TABLES LIKE 'reports'");
    if ($checkTable->rowCount() == 0) {
        sendApiResponse(false, 'جدول البلاغات غير موجود في قاعدة البيانات', null, 500);
    }
} catch (Exception $e) {
    sendApiResponse(false, 'خطأ في قاعدة البيانات', null, 500);
}

// ============================================
// معالجة طلب POST - إنشاء بلاغ
// ============================================
if ($method === 'POST' && $action === 'create') {

    // قراءة البيانات من JSON أو FormData
    $input = [];

    $rawInput = file_get_contents('php://input');
    if ($rawInput) {
        $jsonInput = json_decode($rawInput, true);
        if ($jsonInput) {
            $input = $jsonInput;
        }
    }

    // دمج مع POST
    if (!empty($_POST)) {
        $input = array_merge($input, $_POST);
    }

    // التحقق من البيانات المطلوبة
    if (empty($input['report_type']) || empty($input['description'])) {
        sendApiResponse(false, 'يرجى ملء نوع البلاغ ووصف الحادثة', null, 400);
    }

    // استخدام دالة sanitize من utils/functions.php
    $reportType = sanitize($input['report_type'] ?? '', 'string');
    $description = sanitize($input['description'] ?? '', 'text');
    $name = !empty($input['name']) ? sanitize($input['name'], 'string') : '';
    $email = !empty($input['email']) ? sanitize($input['email'], 'email') : '';
    $phone = !empty($input['phone']) ? sanitize($input['phone'], 'string') : '';
    $location = !empty($input['location']) ? sanitize($input['location'], 'text') : '';
    $relatedLinks = !empty($input['related_links']) ? sanitize($input['related_links'], 'text') : '';

    if (!empty($relatedLinks)) {
        $description .= "\n\n--- روابط ذات صلة ---\n" . $relatedLinks;
    }

    // التحقق من خيار إخفاء الهوية
    $isAnonymous = false;
    if (isset($input['is_anonymous'])) {
        $isAnonymous = ($input['is_anonymous'] === true || $input['is_anonymous'] === 'true' || $input['is_anonymous'] === 1);
    }

    // التحقق من صحة البريد الإلكتروني
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendApiResponse(false, 'البريد الإلكتروني غير صالح', null, 400);
    }

    // التحقق من نوع البلاغ
    $validTypes = getReportTypes();
    if (!in_array($reportType, $validTypes)) {
        sendApiResponse(false, 'نوع البلاغ غير صالح', null, 400);
    }

    // تحديد الأولوية
    $priority = determinePriority($reportType);
    $reportNumber = 'REP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $subject = 'بلاغ: ' . getReportTypeLabel($reportType);

    try {
        // إدخال البلاغ في قاعدة البيانات
        $sql = "INSERT INTO reports (
            type, category, name, email, phone, location, 
            subject, message, priority, status, attachments, 
            ip_address, user_agent, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, NOW())";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            'report',
            $reportType,
            $isAnonymous ? null : ($name ?: null),
            $isAnonymous ? null : ($email ?: null),
            $isAnonymous ? null : ($phone ?: null),
            $location ?: null,
            $subject,
            $description,
            $priority,
            null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);

        if (!$result) {
            sendApiResponse(false, 'فشل حفظ البلاغ', null, 500);
        }

        $reportId = $pdo->lastInsertId();

        // معالجة رفع الملفات بأمان
        $uploadedFiles = [];
        if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
            $uploadDir = dirname(__DIR__) . '/uploads/reports/' . $reportNumber . '/';

            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // قائمة الامتدادات المسموح بها (Whitelist)
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
            // قائمة MIME Types المسموح بها
            $allowedMimeTypes = [
                'image/jpeg',
                'image/png',
                'image/gif',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain'
            ];

            $files = $_FILES['attachments'];
            $fileCount = count($files['name']);

            for ($i = 0; $i < min($fileCount, 5); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $fileName = $files['name'][$i];
                    $fileTmpName = $files['tmp_name'][$i];
                    $fileSize = $files['size'][$i];

                    // 1. التحقق من حجم الملف (max 10MB)
                    if ($fileSize > 10 * 1024 * 1024)
                        continue;

                    // 2. التحقق من الامتداد
                    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    if (!in_array($fileExt, $allowedExtensions)) {
                        continue; // تخطي الملفات غير المسموحة
                    }

                    // 3. التحقق من MIME Type الحقيقي
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = finfo_file($finfo, $fileTmpName);
                    finfo_close($finfo);

                    if (!in_array($mimeType, $allowedMimeTypes)) {
                        continue;
                    }

                    // 4. إعادة تسمية الملف بشكل آمن تماماً
                    $newFileName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExt;
                    $filePath = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpName, $filePath)) {
                        $uploadedFiles[] = [
                            'name' => htmlspecialchars($fileName), // حفظ الاسم الأصلي للعرض فقط
                            'path' => 'uploads/reports/' . $reportNumber . '/' . $newFileName,
                            'size' => $fileSize
                        ];
                    }
                }
            }

            if (!empty($uploadedFiles)) {
                $updateStmt = $pdo->prepare("UPDATE reports SET attachments = ? WHERE id = ?");
                $updateStmt->execute([json_encode($uploadedFiles), $reportId]);
            }
        }

        sendApiResponse(true, 'تم إرسال البلاغ بنجاح', [
            'report_id' => (int) $reportId,
            'report_number' => $reportNumber,
            'message' => 'سيتم مراجعة بلاغك خلال 24-48 ساعة'
        ], 201);

    } catch (Exception $e) {
        sendApiResponse(false, 'حدث خطأ أثناء حفظ البلاغ', null, 500);
    }
}

// ============================================
// معالجة طلب GET
// ============================================
if ($method === 'GET') {

    if ($action === 'types') {
        // إرجاع أنواع البلاغات
        $types = [];
        foreach (getReportTypes() as $type) {
            $types[] = [
                'value' => $type,
                'label' => getReportTypeLabel($type)
            ];
        }
        sendApiResponse(true, 'تم جلب أنواع البلاغات', ['types' => $types]);
    }

    // إرجاع إحصائيات البلاغات
    try {
        $stats = [];
        $stats['total'] = (int) $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
        $stats['pending'] = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
        $stats['in_progress'] = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'in_progress'")->fetchColumn();
        $stats['resolved'] = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'resolved'")->fetchColumn();
        $stats['today'] = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE DATE(created_at) = CURDATE()")->fetchColumn();

        sendApiResponse(true, 'تم جلب الإحصائيات', ['stats' => $stats]);
    } catch (Exception $e) {
        sendApiResponse(false, 'حدث خطأ أثناء جلب البيانات', null, 500);
    }
}

// ============================================
// طلب غير مدعوم
// ============================================
sendApiResponse(false, 'طريقة الطلب غير مدعومة', null, 400);

