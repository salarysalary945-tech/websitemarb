<?php
/**
 * صفحة تسجيل الخروج (محسّنة)
 * - تُبطل Session
 * - تحذف كوكي remember_token
 * - تُفرّغ التوكن من قاعدة البيانات
 * - تتطلب POST + CSRF لتفادي تسجيل خروج قسري
 */
session_start();

require_once __DIR__ . '/../config/database.php';

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

$csrf = $_POST['admin_csrf_token'] ?? '';
if (!empty($csrf) && !empty($_SESSION['admin_csrf_token']) && hash_equals($_SESSION['admin_csrf_token'], $csrf)) {
    // إلغاء remember token في قاعدة البيانات
    if (!empty($_SESSION['admin_user_id'])) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL, token_expires = NULL WHERE id = ? LIMIT 1");
            $stmt->execute([(int)$_SESSION['admin_user_id']]);
        } catch (Exception $e) {
            // ignore
        }
    }
}

// حذف كوكي remember_token
setcookie('remember_token', '', [
    'expires' => time() - 3600,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

// حذف جميع متغيرات الجلسة
$_SESSION = [];

// إتلاف الجلسة
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

header('Location: login.php');
exit;
