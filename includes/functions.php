<?php
declare(strict_types=1);

/**
 * ==========================================================
 * MOODIFY - GLOBAL APPLICATION FUNCTIONS
 * ==========================================================
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Database connection.
 */
function getPDO(): PDO
{
    global $pdo;

    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Database connection is unavailable.');
    }

    return $pdo;
}

/**
 * Escape output and prevent XSS.
 */
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Generate application URLs.
 */
function url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');

    return $path === '' ? $base . '/' : $base . '/' . $path;
}

/**
 * Redirect to another page.
 */
function redirect(string $path): never
{
    $destination = preg_match('/^https?:\/\//i', $path)
        ? $path
        : url($path);

    header('Location: ' . $destination);
    exit;
}

/**
 * Get logged-in user ID.
 */
function currentUserId(): ?int
{
    return isset($_SESSION['user_id'])
        ? (int) $_SESSION['user_id']
        : null;
}

/**
 * Check login status.
 */
function isLoggedIn(): bool
{
    return currentUserId() !== null;
}

/**
 * Get current user information.
 */
function currentUser(): ?array
{
    static $cachedUser = null;
    static $loaded = false;

    if (!isLoggedIn()) {
        return null;
    }

    if ($loaded) {
        return $cachedUser;
    }

    $loaded = true;

    try {
        $stmt = getPDO()->prepare(
            'SELECT * FROM users WHERE id = :id LIMIT 1'
        );

        $stmt->execute([
            'id' => currentUserId()
        ]);

        $cachedUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    } catch (PDOException $exception) {
        error_log('Current user error: ' . $exception->getMessage());
    }

    return $cachedUser;
}

/**
 * Check administrator status.
 */
function isAdmin(): bool
{
    $user = currentUser();

    return $user !== null
        && ($user['role'] ?? '') === 'admin';
}

/**
 * Require authentication.
 */
function requireLogin(): void
{
    if (!isLoggedIn() || currentUser() === null) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Require administrator access.
 */
function requireAdmin(): void
{
    requireLogin();

    if (!isAdmin()) {
        setFlash('danger', 'You are not authorized to access this page.');
        redirect('index.php');
    }
}

/**
 * Generate CSRF token.
 */
function csrfToken(): string
{
    if (
        empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token.
 */
function verifyCsrfToken(?string $token): bool
{
    if (
        $token === null
        || empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF hidden input.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . e(csrfToken())
        . '">';
}

/**
 * Validate submitted CSRF token.
 */
function validateCsrf(): bool
{
    $token = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? null;

    return verifyCsrfToken(
        is_string($token) ? $token : null
    );
}

/**
 * Set flash message.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_messages'] ??= [];

    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve flash messages.
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash_messages'])) {
        return null;
    }

    $messages = $_SESSION['flash_messages'];

    unset($_SESSION['flash_messages']);

    return $messages[0] ?? null;
}

/**
 * Hash password.
 */
function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password.
 */
function verifyPassword(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * Validate password length.
 */
function validPassword(string $password): bool
{
    return strlen($password) >= 8;
}

/**
 * Log out user.
 */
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
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Regenerate session ID.
 */
function regenerateSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Get all active moods.
 */
function getMoods(): array
{
    try {
        $stmt = getPDO()->query(
            'SELECT *
             FROM moods
             WHERE is_active = 1
             ORDER BY name ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $exception) {
        error_log('Get moods error: ' . $exception->getMessage());
        return [];
    }
}

/**
 * Get all active categories.
 */
function getCategories(): array
{
    try {
        $stmt = getPDO()->query(
            'SELECT *
             FROM categories
             WHERE is_active = 1
             ORDER BY name ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $exception) {
        error_log('Get categories error: ' . $exception->getMessage());
        return [];
    }
}

/**
 * Log administrator activity.
 */
function logAdminActivity(
    string $action,
    string $description = ''
): void {
    if (!isAdmin()) {
        return;
    }

    try {
        $stmt = getPDO()->prepare(
            'INSERT INTO admin_activity_logs
            (admin_id, action, description, ip_address, user_agent)
            VALUES
            (:admin_id, :action, :description, :ip_address, :user_agent)'
        );

        $stmt->execute([
            'admin_id' => currentUserId(),
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => substr(
                $_SERVER['HTTP_USER_AGENT'] ?? '',
                0,
                500
            )
        ]);

    } catch (PDOException $exception) {
        error_log('Admin activity error: ' . $exception->getMessage());
    }
}

/**
 * Format date.
 */
function formatDate(
    ?string $date,
    string $format = 'd M Y'
): string {
    if (empty($date)) {
        return '';
    }

    try {
        return (new DateTime($date))->format($format);
    } catch (Exception $exception) {
        return '';
    }
}

/**
 * Get user preference.
 */
function getUserPreference(
    string $key,
    mixed $default = null
): mixed {
    $userId = currentUserId();

    if ($userId === null) {
        return $default;
    }

    try {
        $stmt = getPDO()->prepare(
            'SELECT preference_value
             FROM user_preferences
             WHERE user_id = :user_id
             AND preference_key = :preference_key
             LIMIT 1'
        );

        $stmt->execute([
            'user_id' => $userId,
            'preference_key' => $key
        ]);

        $value = $stmt->fetchColumn();

        return $value === false ? $default : $value;

    } catch (PDOException $exception) {
        error_log('Preference error: ' . $exception->getMessage());
        return $default;
    }
}

/**
 * Get current theme.
 */
function currentTheme(): string
{
    $theme = getUserPreference('theme', 'light');

    return in_array($theme, ['light', 'dark'], true)
        ? $theme
        : 'light';
}

/**
 * Get today's date.
 */
function today(): string
{
    return date('Y-m-d');
}

/**
 * Check whether request is AJAX.
 */
function isAjaxRequest(): bool
{
    return strtolower(
        $_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''
    ) === 'xmlhttprequest'
        || str_contains(
            strtolower($_SERVER['HTTP_ACCEPT'] ?? ''),
            'application/json'
        );
}

/**
 * Return JSON response.
 */
function jsonResponse(
    array $data,
    int $statusCode = 200
): never {
    http_response_code($statusCode);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    exit;
}

/**
 * Validate email address.
 */
function validEmail(string $email): bool
{
    return filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    ) !== false;
}
