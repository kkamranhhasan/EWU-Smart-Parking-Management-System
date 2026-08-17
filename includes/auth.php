<?php
/**
 * Session Bootstrap & Authentication Guards
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

/**
 * Start secure session if not already started.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Session timeout
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logout_user(false);
        set_flash('warning', 'Your session has expired. Please log in again.');
        redirect(url('auth/login.php'));
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Attempt remember-me login.
 */
function try_remember_login(): void
{
    if (is_logged_in()) {
        return;
    }
    if (empty($_COOKIE[REMEMBER_COOKIE])) {
        return;
    }

    $token = $_COOKIE[REMEMBER_COOKIE];
    $stmt = db()->prepare(
        'SELECT user_id, ewu_id, full_name, email, role, status
         FROM users WHERE remember_token = ? AND status = \'Active\' LIMIT 1'
    );
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        establish_session($user);
    } else {
        setcookie(REMEMBER_COOKIE, '', time() - 3600, '/');
    }
}

/**
 * Establish authenticated session from user row.
 */
function establish_session(array $user): void
{
    init_session();
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['user_id']   = (int) $user['user_id'];
    $_SESSION['ewu_id']    = $user['ewu_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['last_activity'] = time();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_role(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function current_name(): string
{
    return (string) ($_SESSION['full_name'] ?? '');
}

/**
 * Require login; optionally restrict to roles.
 * @param string|array|null $roles
 */
function require_login($roles = null): void
{
    init_session();
    try_remember_login();

    if (!is_logged_in()) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || str_contains($_SERVER['REQUEST_URI'] ?? '', '/ajax/')) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.', 'slots' => []]);
            exit;
        }
        set_flash('warning', 'Please log in to continue.');
        redirect(url('auth/login.php'));
    }

    if ($roles !== null) {
        $allowed = (array) $roles;
        if (!in_array(current_role(), $allowed, true)) {
            set_flash('danger', 'You are not authorized to access that page.');
            redirect(role_dashboard(current_role()));
        }
    }
}

/**
 * Authenticate user credentials.
 * @return array{success:bool, message:string, user?:array}
 */
function attempt_login(string $email, string $password, bool $remember = false): array
{
    $stmt = db()->prepare(
        'SELECT user_id, ewu_id, full_name, email, password, role, status
         FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || $password !== $user['password']) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    if ($user['status'] === 'Pending') {
        return ['success' => false, 'message' => 'Your account is waiting for administrator approval.'];
    }
    if ($user['status'] === 'Rejected') {
        return ['success' => false, 'message' => 'Your registration has been rejected by the administrator.'];
    }
    if ($user['status'] === 'Inactive') {
        return ['success' => false, 'message' => 'Your account is inactive. Please contact the administrator.'];
    }
    if ($user['status'] !== 'Active') {
        return ['success' => false, 'message' => 'Your account is not active. Please contact the administrator.'];
    }

    establish_session($user);

    // Update last login
    $upd = db()->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?');
    $upd->execute([(int) $user['user_id']]);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $tok = db()->prepare('UPDATE users SET remember_token = ? WHERE user_id = ?');
        $tok->execute([$token, (int) $user['user_id']]);
        setcookie(
            REMEMBER_COOKIE,
            $token,
            [
                'expires'  => time() + (REMEMBER_DAYS * 86400),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    return ['success' => true, 'message' => 'Login successful.', 'user' => $user];
}

/**
 * Logout current user.
 */
function logout_user(bool $clearRemember = true): void
{
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        @session_start();
    }

    if ($clearRemember) {
        $userId = current_user_id();
        if ($userId > 0) {
            try {
                $stmt = db()->prepare('UPDATE users SET remember_token = NULL WHERE user_id = ?');
                $stmt->execute([$userId]);
            } catch (\Throwable $e) {
                // Ignore DB error on logout
            }
        }
        if (!empty($_COOKIE[REMEMBER_COOKIE])) {
            try {
                $stmt = db()->prepare('UPDATE users SET remember_token = NULL WHERE remember_token = ?');
                $stmt->execute([$_COOKIE[REMEMBER_COOKIE]]);
            } catch (\Throwable $e) {
                // Ignore
            }
            setcookie(REMEMBER_COOKIE, '', time() - 3600, '/');
            unset($_COOKIE[REMEMBER_COOKIE]);
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], (bool) $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_destroy();
    }
}
