<?php
/**
 * Admin Auth Guard
 * - Secure session cookie settings
 * - Auto-login via "Remember me" token
 * - Redirect to login if not authenticated
 */

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Clear remember-me cookie (client side)
 */
function clearRememberCookie(bool $secure): void {
    setcookie('remember_token', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Auto-login via remember token if session not present
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)
    && !empty($_COOKIE['remember_token'])
) {
    $rawToken = $_COOKIE['remember_token'];

    // Basic sanity checks
    if (is_string($rawToken) && strlen($rawToken) >= 40) {
        $tokenHash = hash('sha256', $rawToken);

        $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$tokenHash]);
        $user = $stmt->fetch();

        // Validate expiry if column exists/used
        $now = new DateTimeImmutable('now');
        $valid = false;

        if ($user) {
            if (!empty($user['token_expires'])) {
                try {
                    $exp = new DateTimeImmutable($user['token_expires']);
                    $valid = ($exp > $now);
                } catch (Exception $e) {
                    $valid = false;
                }
            } else {
                // If token_expires not used, accept token match
                $valid = true;
            }
        }

        if ($user && $valid) {
            session_regenerate_id(true);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user_id'] = (int)$user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'] ?? 'admin';

            // Rotate token to reduce replay risk
            $newToken = bin2hex(random_bytes(32));
            $newHash  = hash('sha256', $newToken);
            $newExp   = $now->modify('+30 days')->format('Y-m-d H:i:s');

            $upd = $pdo->prepare("UPDATE users SET remember_token = ?, token_expires = ? WHERE id = ? LIMIT 1");
            $upd->execute([$newHash, $newExp, (int)$user['id']]);

            setcookie('remember_token', $newToken, [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            clearRememberCookie($secure);
        }
    } else {
        clearRememberCookie($secure);
    }
}

// Enforce login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// CSRF token for admin actions (e.g., logout via POST)
if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}
