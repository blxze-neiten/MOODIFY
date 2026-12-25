<?php
declare(strict_types=1);

/**
 * ==========================================================
 * MOODIFY - USER AUTHENTICATION
 * Registration, Login, Logout and Session Management
 * ==========================================================
 */

require_once __DIR__ . '/functions.php';


/**
 * Register a new user.
 */
function registerUser(
    string $name,
    string $username,
    string $email,
    string $password
): array {
    $pdo = getPDO();

    $name = trim($name);
    $username = trim($username);
    $email = strtolower(trim($email));

    if ($name === '' || $username === '' || !validEmail($email)) {
        return [
            'success' => false,
            'message' => 'Please provide valid registration details.'
        ];
    }

    if (!validPassword($password)) {
        return [
            'success' => false,
            'message' => 'Your password must contain at least '
                . PASSWORD_MIN_LENGTH . ' characters.'
        ];
    }

    $stmt = $pdo->prepare("
        SELECT id
        FROM users
        WHERE email = ? OR username = ?
        LIMIT 1
    ");

    $stmt->execute([$email, $username]);

    if ($stmt->fetch()) {
        return [
            'success' => false,
            'message' => 'That email or username is already registered.'
        ];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO users (
                username,
                full_name,
                email,
                password,
                role,
                account_status,
                created_at,
                updated_at
            )
            VALUES (?, ?, ?, ?, 'user', 'active', NOW(), NOW())
        ");

        $stmt->execute([
            $username,
            $name,
            $email,
            hashPassword($password)
        ]);

        $userId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO user_preferences (user_id)
            VALUES (?)
        ");

        $stmt->execute([$userId]);

        $pdo->commit();

        return [
            'success' => true,
            'message' => 'Your account has been created successfully.',
            'user_id' => $userId
        ];

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'MOODIFY Registration Error: ' . $exception->getMessage()
        );

        return [
            'success' => false,
            'message' => 'Registration failed. Please try again.'
        ];
    }
}


/**
 * Authenticate a user.
 */
function loginUser(string $email, string $password): array
{
    $pdo = getPDO();

    $email = strtolower(trim($email));

    if (!validEmail($email) || $password === '') {
        return [
            'success' => false,
            'message' => 'Invalid email or password.'
        ];
    }

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !verifyPassword($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Invalid email or password.'
        ];
    }

    // Check the actual account_status column.
    if ($user['account_status'] !== 'active') {
        return [
            'success' => false,
            'message' => 'Your account is currently inactive.'
        ];
    }

    // Regenerate the session ID after successful authentication.
    regenerateSession();

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user'] = $user;
    $_SESSION['last_activity'] = time();

    // Update the last login timestamp.
    $update = $pdo->prepare("
        UPDATE users
        SET last_login_at = NOW()
        WHERE id = ?
    ");

    $update->execute([(int) $user['id']]);

    return [
        'success' => true,
        'message' => 'Login successful.',
        'user' => $user
    ];
}


/**
 * Log out the current user.
 */
function logoutUserSession(): void
{
    logoutUser();
}


/**
 * Check whether the current session has expired.
 */
function checkSessionTimeout(): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    $timeout = defined('SESSION_TIMEOUT')
        ? SESSION_TIMEOUT
        : 1800;

    $lastActivity = $_SESSION['last_activity'] ?? time();

    if (time() - (int) $lastActivity > $timeout) {
        logoutUser();

        return true;
    }

    $_SESSION['last_activity'] = time();

    return false;
}


/**
 * Record the user's daily activity.
 */
function recordDailyActivity(int $userId): void
{
    $pdo = getPDO();

    $stmt = $pdo->prepare("
        INSERT INTO daily_activity (user_id, activity_date)
        VALUES (?, CURDATE())
        ON DUPLICATE KEY UPDATE activity_date = VALUES(activity_date)
    ");

    $stmt->execute([$userId]);
}


/**
 * Require an authenticated user.
 */
function authenticateUser(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');

        redirect('login.php');
    }

    if (checkSessionTimeout()) {
        setFlash('warning', 'Your session expired. Please log in again.');

        redirect('login.php');
    }
}


/**
 * Require an administrator.
 */
function authenticateAdmin(): void
{
    authenticateUser();

    if (!isAdmin()) {
        http_response_code(403);

        exit('Access denied. Administrator privileges are required.');
    }
}
