<?php
/**
 * ฟังก์ชันจัดการ Session, การตรวจสอบสิทธิ์, CSRF และการตรวจอีเมล @bangkok.go.th
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    // อนุญาตให้ทำงานได้แม้ไม่มี SSL (http://) โดยไม่โดนค่า php.ini ของ Server บังคับ cookie_secure
    $cookieSecure = defined('SESSION_COOKIE_SECURE') ? (bool) SESSION_COOKIE_SECURE : false;
    @ini_set('session.cookie_secure', $cookieSecure ? '1' : '0');
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.use_only_cookies', '1');

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $cookieSecure, true);
    }
    session_start();
}

/**
 * ตรวจสอบว่าอีเมลถูกต้องและลงท้ายด้วย @bangkok.go.th เท่านั้น
 */
function isAllowedBangkokEmail(string $email): bool
{
    $email = trim(strtolower($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $domain = strtolower(ALLOWED_EMAIL_DOMAIN);
    $pattern = '/^[a-z0-9._%+\-]+@' . preg_quote($domain, '/') . '$/i';
    return (bool) preg_match($pattern, $email);
}

/**
 * ดึงข้อมูลผู้ใช้ปัจจุบันจากฐานข้อมูล (อัปเดตล่าสุดเสมอ)
 */
function currentUser(): ?array
{
    static $cachedUser = false;

    if ($cachedUser !== false) {
        return $cachedUser;
    }

    if (empty($_SESSION['user_id'])) {
        $cachedUser = null;
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, email, full_name, department, division, work_group, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function requireLogin(string $message = 'กรุณาเข้าสู่ระบบด้วยอีเมล @bangkok.go.th ก่อนดำเนินการ'): void
{
    if (!isLoggedIn()) {
        setFlash('warning', $message);
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header('Location: login.php?next=' . urlencode($next));
        exit;
    }
}

function enforceViewAccess(): void
{
    if (REQUIRE_LOGIN_TO_VIEW) {
        requireLogin();
    }
}

function loginUser(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function canEditMeeting(array $meeting, ?array $user = null): bool
{
    $user = $user ?? currentUser();
    if (!$user) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    return (int) $meeting['created_by'] === (int) $user['id'];
}

// ============================================================
// CSRF Token Protection
// ============================================================
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================================
// Flash Messages
// ============================================================
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
