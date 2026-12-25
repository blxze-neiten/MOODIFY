
<?php
/**
 * MOODIFY - FORGOT PASSWORD
 * Secure password reset request handler.
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/flash.php';

$pageTitle = 'Forgot Password';

$successMessage = '';
$errorMessage = '';
$developmentResetLink = '';

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {
        http_response_code(403);
        $errorMessage = 'Your session has expired. Please refresh the page and try again.';

    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));

        if (!validEmail($email)) {

            $errorMessage = 'Please enter a valid email address.';

        } else {

            try {

                // Find the account associated with this email.
                $stmt = $pdo->prepare("
                    SELECT id, email, account_status
                    FROM users
                    WHERE email = ?
                    LIMIT 1
                ");

                $stmt->execute([$email]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                /*
                 * Always display the same general response.
                 * This helps prevent account email enumeration.
                 */
                $successMessage = 'If an active account exists with that email address, a password reset request has been created.';

                if ($user && $user['account_status'] === 'active') {

                    // Generate a cryptographically secure token.
                    $token = bin2hex(random_bytes(32));

                    // Store only the token hash in the database.
                    $tokenHash = hash('sha256', $token);

                    // Token expires after one hour.
                    $expiresAt = date('Y-m-d H:i:s', time() + 3600);

                    $pdo->beginTransaction();

                    // Invalidate previous unused reset tokens.
                    $deleteStmt = $pdo->prepare("
                        UPDATE password_resets
                        SET used_at = NOW()
                        WHERE user_id = ?
                        AND used_at IS NULL
                    ");

                    $deleteStmt->execute([$user['id']]);

                    // Save the new reset token.
                    $insertStmt = $pdo->prepare("
                        INSERT INTO password_resets
                            (user_id, token_hash, expires_at)
                        VALUES
                            (?, ?, ?)
                    ");

                    $insertStmt->execute([
                        $user['id'],
                        $tokenHash,
                        $expiresAt
                    ]);

                    $pdo->commit();

                    // Build the reset URL.
                    $developmentResetLink = url(
                        'reset-password.php?token=' . urlencode($token)
                    );

                    /*
                     * Development mode:
                     * Display the link on the page for local testing.
                     *
                     * Production mode:
                     * Do not expose the reset link in the browser.
                     * Email delivery will need to be configured.
                     */
                    if (defined('APP_ENV') && APP_ENV !== 'development') {
                        $developmentResetLink = '';
                    }
                }

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('MOODIFY password reset request error: ' . $e->getMessage());

                if (strpos($e->getMessage(), 'password_resets') !== false) {

                    $errorMessage = 'The password reset database table has not been created yet. Please import database/password_reset.sql using phpMyAdmin.';

                } else {

                    $errorMessage = 'Something went wrong while processing your request. Please try again later.';
                }

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('MOODIFY password reset error: ' . $e->getMessage());

                $errorMessage = 'Something went wrong. Please try again later.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">

        <div class="auth-card">

            <div class="auth-header">

                <div class="auth-icon">
                    <i class="fas fa-key"></i>
                </div>

                <h1>Forgot Password?</h1>

                <p>
                    Don't worry. Enter your registered email address
                    and we'll help you reset your password.
                </p>

            </div>

            <?php if ($errorMessage): ?>

                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= e($errorMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($successMessage): ?>

                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= e($successMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($developmentResetLink): ?>

                <div class="alert alert-info">

                    <h6 class="fw-bold">
                        <i class="fas fa-code me-2"></i>
                        Development Reset Link
                    </h6>

                    <p class="small mb-2">
                        Email delivery is not configured yet.
                        Use the link below to test password resetting.
                        This link expires after one hour.
                    </p>

                    <div class="mb-3">
                        <input
                            type="text"
                            class="form-control"
                            value="<?= e($developmentResetLink) ?>"
                            readonly
                            onclick="this.select()"
                        >
                    </div>

                    <a
                        href="<?= e($developmentResetLink) ?>"
                        class="btn btn-primary w-100"
                    >
                        <i class="fas fa-lock me-2"></i>
                        Reset My Password
                    </a>

                </div>

            <?php endif; ?>

            <form method="POST" action="<?= e(url('forgot-password.php')) ?>">

                <?= csrfField() ?>

                <div class="mb-4">

                    <label for="email" class="form-label">
                        Email Address
                    </label>

                    <div class="input-group">

                        <span class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </span>

                        <input
                            type="email"
                            name="email"
                            id="email"
                            class="form-control"
                            placeholder="Enter your registered email"
                            value="<?= e($email) ?>"
                            maxlength="150"
                            autocomplete="email"
                            required
                        >

                    </div>

                </div>

                <button
                    type="submit"
                    class="btn btn-primary w-100"
                >
                    <i class="fas fa-paper-plane me-2"></i>
                    Send Reset Request
                </button>

            </form>

            <div class="auth-footer mt-4">

                <a href="<?= e(url('login.php')) ?>">
                    <i class="fas fa-arrow-left me-2"></i>
                    Back to Login
                </a>

            </div>

        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
