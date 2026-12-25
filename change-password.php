
<?php
/**
 * =========================================================
 * MOODIFY - CHANGE PASSWORD
 * File: change-password.php
 * =========================================================
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

// Only authenticated users can change passwords.
requireLogin();

$userId = currentUserId();

$pageTitle = 'Change Password';

$errors = [];

// Process password change.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    validateCsrf();

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate required fields.
    if (
        $currentPassword === '' ||
        $newPassword === '' ||
        $confirmPassword === ''
    ) {
        $errors[] = 'All password fields are required.';
    }

    // Validate new password length.
    if (
        $newPassword !== '' &&
        !validPassword($newPassword)
    ) {
        $errors[] = 'Your new password must contain at least '
            . PASSWORD_MIN_LENGTH . ' characters.';
    }

    // Confirm new password.
    if (
        $newPassword !== '' &&
        $confirmPassword !== '' &&
        $newPassword !== $confirmPassword
    ) {
        $errors[] = 'Your new passwords do not match.';
    }

    // Prevent reusing the current password.
    if (
        $currentPassword !== '' &&
        $newPassword !== '' &&
        $currentPassword === $newPassword
    ) {
        $errors[] = 'Your new password must be different from your current password.';
    }

    if (empty($errors)) {

        try {

            // Retrieve current password hash.
            $passwordStatement = $pdo->prepare("
                SELECT password
                FROM users
                WHERE id = ?
                AND account_status = 'active'
                LIMIT 1
            ");

            $passwordStatement->execute([$userId]);

            $userRecord = $passwordStatement->fetch(PDO::FETCH_ASSOC);

            if (!$userRecord) {

                $errors[] = 'Your account could not be verified. Please log in again.';

            } elseif (!verifyPassword(
                $currentPassword,
                $userRecord['password']
            )) {

                $errors[] = 'Your current password is incorrect.';

            } else {

                // Hash the new password.
                $newPasswordHash = hashPassword($newPassword);

                // Update password.
                $updateStatement = $pdo->prepare("
                    UPDATE users
                    SET
                        password = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");

                $updateStatement->execute([
                    $newPasswordHash,
                    $userId
                ]);

                // Invalidate other active sessions.
                // The current session remains logged in.
                setFlash(
                    'success',
                    'Your password has been changed successfully.'
                );

                redirect('change-password.php');
            }

        } catch (PDOException $exception) {

            error_log(
                'MOODIFY password change error: '
                . $exception->getMessage()
            );

            $errors[] = 'Unable to change your password right now. Please try again.';
        }
    }
}

// Load header.
require_once __DIR__ . '/includes/header.php';

showFlash();
?>

<section class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-7 col-xl-6">

            <!-- PAGE HEADER -->
            <div class="text-center mb-4">

                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex align-items-center justify-content-center mb-3"
                     style="width: 85px; height: 85px;">

                    <i class="fas fa-lock text-primary"
                       style="font-size: 2.3rem;"></i>

                </div>

                <h1 class="fw-bold">
                    Change Password
                </h1>

                <p class="text-muted">
                    Keep your MOODIFY account protected with
                    a strong password.
                </p>

            </div>

            <!-- VALIDATION ERRORS -->
            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger rounded-3">

                    <h6 class="fw-bold">
                        Please correct the following:
                    </h6>

                    <ul class="mb-0">

                        <?php foreach ($errors as $error): ?>

                            <li><?= e($error) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>

            <!-- PASSWORD FORM -->
            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body p-4 p-md-5">

                    <form method="POST"
                          action="<?= e(url('change-password.php')) ?>">

                        <?= csrfField() ?>

                        <!-- CURRENT PASSWORD -->
                        <div class="mb-4">

                            <label for="current_password"
                                   class="form-label fw-semibold">

                                Current Password

                            </label>

                            <div class="input-group">

                                <input
                                    type="password"
                                    class="form-control"
                                    id="current_password"
                                    name="current_password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-toggle-password="current_password"
                                    aria-label="Show or hide current password"
                                >

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                        <!-- NEW PASSWORD -->
                        <div class="mb-4">

                            <label for="new_password"
                                   class="form-label fw-semibold">

                                New Password

                            </label>

                            <div class="input-group">

                                <input
                                    type="password"
                                    class="form-control"
                                    id="new_password"
                                    name="new_password"
                                    minlength="<?= (int) PASSWORD_MIN_LENGTH ?>"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-toggle-password="new_password"
                                    aria-label="Show or hide new password"
                                >

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                            <small class="text-muted">
                                Minimum <?= (int) PASSWORD_MIN_LENGTH ?>
                                characters.
                            </small>

                        </div>

                        <!-- CONFIRM PASSWORD -->
                        <div class="mb-4">

                            <label for="confirm_password"
                                   class="form-label fw-semibold">

                                Confirm New Password

                            </label>

                            <div class="input-group">

                                <input
                                    type="password"
                                    class="form-control"
                                    id="confirm_password"
                                    name="confirm_password"
                                    minlength="<?= (int) PASSWORD_MIN_LENGTH ?>"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-toggle-password="confirm_password"
                                    aria-label="Show or hide confirmation password"
                                >

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                        <!-- SUBMIT -->
                        <button type="submit"
                                class="btn btn-primary w-100 py-2">

                            <i class="fas fa-save me-2"></i>
                            Update Password

                        </button>

                    </form>

                    <div class="text-center mt-4">

                        <a href="<?= e(url('settings.php')) ?>"
                           class="text-decoration-none">

                            <i class="fas fa-arrow-left me-1"></i>
                            Back to Settings

                        </a>

                    </div>

                </div>

            </div>

            <!-- SECURITY INFORMATION -->
            <div class="alert alert-info mt-4 rounded-3">

                <i class="fas fa-shield-alt me-2"></i>

                <strong>Security tip:</strong>

                Never share your password with anyone.
                Use a unique password that you do not use
                on other websites.

            </div>

        </div>

    </div>

</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
