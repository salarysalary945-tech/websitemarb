<?php
/**
 * لوحة التحكم - تسجيل الدخول
 * Admin Panel Login
 */

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once '../config/database.php';

$error = '';
$success = '';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// إذا كان المستخدم مسجل دخول بالفعل
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

/**
 * Rate limit login attempts (basic, session-based)
 * NOTE: Better to store server-side (DB/Redis). This still stops most casual brute-force.
 */
function isRateLimited(string $ip, string $username): bool {
    global $pdo;
    $windowSeconds = 10 * 60; // 10 minutes
    $maxAttemptsPerUser = 5;
    // حد عام حسب IP حتى لو غيّر اسم المستخدم (أقوى ضد brute-force)
    $maxAttemptsPerIp = 20;

    // Preferred: DB-based rate limiting (persists across sessions/devices)
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS login_attempts (\n"
            . "  id INT UNSIGNED NOT NULL AUTO_INCREMENT,\n"
            . "  ip VARCHAR(45) NOT NULL,\n"
            . "  username VARCHAR(50) NOT NULL,\n"
            . "  success TINYINT(1) NOT NULL DEFAULT 0,\n"
            . "  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n"
            . "  PRIMARY KEY (id),\n"
            . "  KEY idx_login_attempts_ip_user_time (ip, username, attempted_at),\n"
            . "  KEY idx_login_attempts_ip_time (ip, attempted_at),\n"
            . "  KEY idx_login_attempts_time (attempted_at)\n"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Count failed attempts in window
        $since = (new DateTimeImmutable('now'))->modify('-' . $windowSeconds . ' seconds')->format('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM login_attempts\n"
            . "WHERE ip = ? AND username = ? AND success = 0 AND attempted_at >= ?"
        );
        $stmt->execute([$ip, $username, $since]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $countUser = (int)($row['c'] ?? 0);

        // Count failed attempts per IP (regardless of username)
        $stmt2 = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM login_attempts\n"
            . "WHERE ip = ? AND success = 0 AND attempted_at >= ?"
        );
        $stmt2->execute([$ip, $since]);
        $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);
        $countIp = (int)($row2['c'] ?? 0);

        return ($countUser >= $maxAttemptsPerUser) || ($countIp >= $maxAttemptsPerIp);
    } catch (Exception $e) {
        // Fallback: session-based (still useful)
        $keyUser = hash('sha256', $ip . '|' . $username);
        $keyIp = hash('sha256', $ip);

        if (!isset($_SESSION['login_rl'])) {
            $_SESSION['login_rl'] = [];
        }

        $entryUser = $_SESSION['login_rl'][$keyUser] ?? ['count' => 0, 'first' => time()];
        $entryIp = $_SESSION['login_rl'][$keyIp] ?? ['count' => 0, 'first' => time()];

        if (time() - (int)$entryUser['first'] > $windowSeconds) {
            $entryUser = ['count' => 0, 'first' => time()];
        }
        if (time() - (int)$entryIp['first'] > $windowSeconds) {
            $entryIp = ['count' => 0, 'first' => time()];
        }

        $_SESSION['login_rl'][$keyUser] = $entryUser;
        $_SESSION['login_rl'][$keyIp] = $entryIp;
        return ((int)$entryUser['count'] >= $maxAttemptsPerUser) || ((int)$entryIp['count'] >= $maxAttemptsPerIp);
    }
}

function bumpRateLimit(string $ip, string $username): void {
    global $pdo;

    // Try to record in DB (preferred)
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO login_attempts (ip, username, success, attempted_at) VALUES (?, ?, 0, NOW())"
        );
        $stmt->execute([$ip, $username]);

        // Best-effort cleanup (keep table small)
        $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 14 DAY)");
        return;
    } catch (Exception $e) {
        // Fallback: session-based
        $keyUser = hash('sha256', $ip . '|' . $username);
        $keyIp = hash('sha256', $ip);
        if (!isset($_SESSION['login_rl'])) {
            $_SESSION['login_rl'] = [];
        }
        $entryUser = $_SESSION['login_rl'][$keyUser] ?? ['count' => 0, 'first' => time()];
        $entryIp = $_SESSION['login_rl'][$keyIp] ?? ['count' => 0, 'first' => time()];
        $entryUser['count'] = (int)$entryUser['count'] + 1;
        $entryIp['count'] = (int)$entryIp['count'] + 1;
        $_SESSION['login_rl'][$keyUser] = $entryUser;
        $_SESSION['login_rl'][$keyIp] = $entryIp;
    }
}

// معالجة نموذج تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $error = 'طلب غير صالح، حاول مرة أخرى';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

            if (isRateLimited($ip, $username)) {
                $error = 'تم تجاوز عدد محاولات تسجيل الدخول. حاول بعد 10 دقائق.';
            } else {
                // البحث عن المستخدم (حسب schema.sql: جدول users وكلمة المرور password_hash)
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    // سجّل محاولة ناجحة (للمراجعة/الحد من الهجمات) - أفضل جهد
                    try {
                        $stmtLog = $pdo->prepare(
                            "INSERT INTO login_attempts (ip, username, success, attempted_at) VALUES (?, ?, 1, NOW())"
                        );
                        $stmtLog->execute([$ip, $username]);
                    } catch (Exception $e) {
                        // ignore
                    }

                    // نجاح: جدّد Session ID لتقليل session fixation
                    session_regenerate_id(true);

                    // تسجيل الدخول عبر Session
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user_id'] = (int)$user['id'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_role'] = $user['role'] ?? 'admin';

                    // "تذكرني" عبر Token + Cookie (أكثر أماناً من إطالة Session)
                    if ($remember) {
                        $token = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $expiresAt = (new DateTimeImmutable('now'))->modify('+30 days')->format('Y-m-d H:i:s');

                        $upd = $pdo->prepare("UPDATE users SET remember_token = ?, token_expires = ? WHERE id = ? LIMIT 1");
                        $upd->execute([$tokenHash, $expiresAt, (int)$user['id']]);

                        setcookie('remember_token', $token, [
                            'expires' => time() + (30 * 24 * 60 * 60),
                            'path' => '/',
                            'secure' => $secure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    } else {
                        // امسح أي توكن سابق
                        $upd = $pdo->prepare("UPDATE users SET remember_token = NULL, token_expires = NULL WHERE id = ? LIMIT 1");
                        $upd->execute([(int)$user['id']]);

                        setcookie('remember_token', '', [
                            'expires' => time() - 3600,
                            'path' => '/',
                            'secure' => $secure,
                            'httponly' => true,
                            'samesite' => 'Lax',
                        ]);
                    }

                    header('Location: index.php');
                    exit;
                } else {
                    bumpRateLimit($ip, $username);
                    $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - لوحة تحكم سد مأرب الرقمي</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0F4C81 0%, #1B2838 100%);
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .login-header {
            background: #0F4C81;
            padding: 30px;
            text-align: center;
            color: #fff;
        }

        .login-header i {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .login-header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .login-header p {
            font-size: 14px;
            opacity: 0.8;
        }

        .login-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #1B2838;
            margin-bottom: 8px;
        }

        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 10px;
            font-size: 15px;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0F4C81;
        }

        .form-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-left: 10px;
            accent-color: #0F4C81;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 14px;
            color: #64748B;
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: #0F4C81;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            font-family: 'Cairo', sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: #0a355c;
            transform: translateY(-2px);
        }

        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }

        .alert-success {
            background: #D1FAE5;
            color: #059669;
            border: 1px solid #A7F3D0;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #0F4C81;
            font-size: 14px;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-shield-alt"></i>
            <h1>لوحة التحكم</h1>
            <p>منصة سد مأرب الرقمي - التوعية السيبرانية</p>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-group">
                    <label for="username">اسم المستخدم</label>
                    <input type="text" id="username" name="username" placeholder="أدخل اسم المستخدم" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" placeholder="أدخل كلمة المرور" required autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="remember" name="remember">
                        تذكرني
                    </label>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </button>
            </form>

            <a href="../index.php" class="back-link">
                <i class="fas fa-arrow-right"></i>
                العودة للموقع الرئيسي
            </a>
        </div>
    </div>
</body>
</html>
