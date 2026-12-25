
<?php
/**
 * MOODIFY - RESET PASSWORD
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/flash.php';

$pageTitle = 'Reset Password';

$errorMessage = '';
$successMessage = '';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$tokenValid = false;
$resetRecord = null;

if (
    $token !== '' &&
    preg_match('/^[a-f0-9]{64}$/', $token)
) {
    try {

        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare("
            SELECT
                pr.id AS reset_id,
                pr.user_id,
                pr.expires_at,
                u.account_status
            FROM password_resets pr
            INNER JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = ?
            AND pr.used_at IS NULL
            AND pr.expires_at > NOW()
            AND u.account_status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$tokenHash]);

        $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        $tokenValid = (bool) $resetRecord;

    } catch (PDOException $e) {

        error_log('MOODIFY reset token verification error: ' . $e->getMessage());

        $errorMessage = 'Unable to verify your reset link. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {

    if (!validateCsrf()) {

        $errorMessage = 'Your session has expired. Please refresh the page and try again.';

    } else {

        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($password === '' || $confirmPassword === '') {

            $errorMessage = 'Please complete both password fields.';

        } elseif ($password !== $confirmPassword) {

            $errorMessage = 'The passwords do not match.';

        } elseif (!validPassword($password)) {

            $errorMessage = 'Your password must contain at least ' .
                PASSWORD_MIN_LENGTH . ' characters.';

        } else {

            try {

                $pdo->beginTransaction();

                /*
                 * Lock the reset token row to prevent
                 * simultaneous reuse of the same token.
                 */
                $lockStmt = $pdo->prepare("
                    SELECT id, user_id
                    FROM password_resets
                    WHERE id = ?
                    AND used_at IS NULL
                    AND expires_at > NOW()
                    FOR UPDATE
                ");

                $lockStmt->execute([$resetRecord['reset_id']]);

                $lockedReset = $lockStmt->fetch(PDO::FETCH_ASSOC);

                if (!$lockedReset) {

                    $pdo->rollBack();

                    $tokenValid = false;

                    $errorMessage = 'This password reset link has expired or has already been used.';

                } else {

                    // Hash the new password.
                    $passwordHash = hashPassword($password);

                    // Update the user's password.
                    $updateUser = $pdo->prepare("
                        UPDATE users
                        SET password = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");

                    $updateUser->execute([
                        $passwordHash,
                        $lockedReset['user_id']
                    ]);

                    // Mark this reset token as used.
                    $updateReset = $pdo->prepare("
                        UPDATE password_resets
                        SET used_at = NOW()
                        WHERE id = ?
                    ");

                    $updateReset->execute([
                        $lockedReset['id']
                    ]);

                    // Invalidate any other outstanding reset tokens.
                    $invalidateStmt = $pdo->prepare("
                        UPDATE password_resets
                        SET used_at = NOW()
                        WHERE user_id = ?
                        AND used_at IS NULL
                    ");

                    $invalidateStmt->execute([
                        $lockedReset['user_id']
                    ]);

                    $pdo->commit();

                    $tokenValid = false;

                    $successMessage = 'Your password has been changed successfully. You can now log in using your new password.';
                }

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('MOODIFY password update error: ' . $e->getMessage());

                $errorMessage = 'We could not update your password. Please try again.';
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
                    <i class="fas fa-lock"></i>
                </div>

                <h1>Reset Your Password</h1>

                <p>
                    Create a new password to secure your MOODIFY account.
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

                    <div class="mt-3">

                        <a
                            href="<?= e(url('login.php')) ?>"
                            class="btn btn-primary"
                        >
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Go to Login
                        </a>

                    </div>

                </div>

            <?php elseif (!$tokenValid): ?>

                <?php if (!$errorMessage): ?>

                    <div class="alert alert-warning">

                        <i class="fas fa-exclamation-triangle me-2"></i>

                        This password reset link is invalid, expired,
                        or has already been used.

                    </div>

                <?php endif; ?>

                <div class="text-center mt-3">

                    <a
                        href="<?= e(url('forgot-password.php')) ?>"
                        class="btn btn-primary"
                    >
                        Request Another Reset Link
                    </a>

                </div>

            <?php else: ?>

                <form
                    method="POST"
                    action="<?= e(url('reset-password.php')) ?>"
                >

                    <?= csrfField() ?>

                    <input
                        type="hidden"
                        name="token"
                        value="<?= e($token) ?>"
                    >

                    <div class="mb-3">

                        <label for="password" class="form-label">
                            New Password
                        </label>

                        <div class="input-group">

                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                minlength="<?= PASSWORD_MIN_LENGTH ?>"
                                autocomplete="new-password"
                                placeholder="Enter your new password"
                                required
                            >

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                data-toggle-password="password"
                                aria-label="Show or hide password"
                            >
                                <i class="fas fa-eye"></i>
                            </button>

                        </div>

                        <small class="text-muted">
                            Minimum <?= PASSWORD_MIN_LENGTH ?> characters.
                        </small>

                    </div>

                    <div class="mb-4">

                        <label for="confirm_password" class="form-label">
                            Confirm New Password
                        </label>

                        <div class="input-group">

                            <input
                                type="password"
                                name="confirm_password"
                                id="confirm_password"
                                class="form-control"
                                minlength="<?= PASSWORD_MIN_LENGTH ?>"
                                autocomplete="new-password"
                                placeholder="Confirm your new password"
                                required
                            >

                            <button
                                type="button"
                                class="btn btn-outline-secondary"
                                data-toggle-password="confirm_password"
                                aria-label="Show or hide password"
                            >
                                <i class="fas fa-eye"></i>
                            </button>

                        </div>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        <i class="fas fa-save me-2"></i>
                        Update Password
                    </button>

                </form>

            <?php endif; ?>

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
