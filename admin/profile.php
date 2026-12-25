
<?php
/**
 * MOODIFY - ADMIN PROFILE
 */

require_once dirname(__DIR__) . '/includes/moods.php';
require_once dirname(__DIR__) . '/includes/flash.php';

requireAdmin();

$pageTitle = 'Administrator Profile';

$admin = currentUser();

if (!$admin) {
    redirect('login.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        setFlash('danger', 'Your session has expired. Please try again.');

        redirect('admin/profile.php');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));

    if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 120) {
        $errors[] = 'Full name is required and must not exceed 120 characters.';
    }

    if (
        !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)
    ) {
        $errors[] = 'Username must contain 3–50 letters, numbers or underscores.';
    }

    if (!validEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {

        try {

            // Check for duplicate username.
            $usernameStmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                AND id != ?
                LIMIT 1
            ");

            $usernameStmt->execute([
                $username,
                (int) $admin['id']
            ]);

            if ($usernameStmt->fetchColumn()) {
                $errors[] = 'That username is already in use.';
            }

            // Check for duplicate email.
            $emailStmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                AND id != ?
                LIMIT 1
            ");

            $emailStmt->execute([
                $email,
                (int) $admin['id']
            ]);

            if ($emailStmt->fetchColumn()) {
                $errors[] = 'That email address is already registered.';
            }

            if (empty($errors)) {

                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET
                        full_name = ?,
                        username = ?,
                        email = ?
                    WHERE id = ?
                    AND role = 'admin'
                ");

                $updateStmt->execute([
                    $fullName,
                    $username,
                    $email,
                    (int) $admin['id']
                ]);

                // Refresh the username in the current session.
                $_SESSION['username'] = $username;

                logAdminActivity(
                    (int) $admin['id'],
                    'ADMIN_PROFILE_UPDATED',
                    'Updated administrator profile details.'
                );

                setFlash(
                    'success',
                    'Your administrator profile has been updated successfully.'
                );

                redirect('admin/profile.php');
            }

        } catch (PDOException $e) {

            error_log('MOODIFY admin profile error: ' . $e->getMessage());

            $errors[] = 'Unable to update your profile. Please try again.';
        }
    }
}

// Reload current administrator details.
$profileStmt = $pdo->prepare("
    SELECT
        id,
        username,
        full_name,
        email,
        role,
        account_status,
        created_at,
        last_login_at
    FROM users
    WHERE id = ?
    AND role = 'admin'
    LIMIT 1
");

$profileStmt->execute([
    (int) $admin['id']
]);

$admin = $profileStmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    logoutUser();
    redirect('login.php');
}

require_once dirname(__DIR__) . '/includes/header.php';

showFlash();
?>

<div class="container py-4">

    <!-- PAGE HEADER -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h1 class="fw-bold mb-1">
                <i class="fas fa-user-shield me-2"></i>
                Administrator Profile
            </h1>

            <p class="text-muted mb-0">
                Manage your administrator account information.
            </p>

        </div>

        <a
            href="<?= e(url('admin/index.php')) ?>"
            class="btn btn-outline-secondary"
        >

            <i class="fas fa-arrow-left me-2"></i>
            Dashboard

        </a>

    </div>

    <div class="row g-4">

        <!-- PROFILE INFORMATION -->

        <div class="col-lg-4">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body text-center p-4">

                    <div
                        class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                        style="width: 100px; height: 100px;"
                    >

                        <i class="fas fa-user-shield fa-3x"></i>

                    </div>

                    <h4 class="fw-bold mb-1">
                        <?= e($admin['full_name']) ?>
                    </h4>

                    <p class="text-muted mb-3">
                        @<?= e($admin['username']) ?>
                    </p>

                    <span class="badge bg-primary mb-3">
                        Administrator
                    </span>

                    <hr>

                    <div class="text-start">

                        <p class="mb-2">

                            <i class="fas fa-envelope text-primary me-2"></i>

                            <?= e($admin['email']) ?>

                        </p>

                        <p class="mb-2">

                            <i class="fas fa-calendar-alt text-primary me-2"></i>

                            Joined <?= e(formatDate($admin['created_at'])) ?>

                        </p>

                        <p class="mb-0">

                            <i class="fas fa-clock text-primary me-2"></i>

                            Last login:

                            <?= $admin['last_login_at']
                                ? e(formatDate($admin['last_login_at']))
                                : 'Not available' ?>

                        </p>

                    </div>

                </div>

            </div>

        </div>

        <!-- EDIT PROFILE -->

        <div class="col-lg-8">

            <div class="card border-0 shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Edit Profile Information
                    </h5>

                </div>

                <div class="card-body p-4">

                    <?php if (!empty($errors)): ?>

                        <div class="alert alert-danger">

                            <strong>
                                Please correct the following:
                            </strong>

                            <ul class="mb-0 mt-2">

                                <?php foreach ($errors as $error): ?>

                                    <li><?= e($error) ?></li>

                                <?php endforeach; ?>

                            </ul>

                        </div>

                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('admin/profile.php')) ?>">

                        <?= csrfField() ?>

                        <div class="mb-3">

                            <label for="full_name" class="form-label">
                                Full Name
                            </label>

                            <input
                                type="text"
                                name="full_name"
                                id="full_name"
                                class="form-control"
                                maxlength="120"
                                value="<?= e($_POST['full_name'] ?? $admin['full_name']) ?>"
                                required
                            >

                        </div>

                        <div class="mb-3">

                            <label for="username" class="form-label">
                                Username
                            </label>

                            <input
                                type="text"
                                name="username"
                                id="username"
                                class="form-control"
                                minlength="3"
                                maxlength="50"
                                value="<?= e($_POST['username'] ?? $admin['username']) ?>"
                                required
                            >

                            <small class="text-muted">
                                Use letters, numbers and underscores.
                            </small>

                        </div>

                        <div class="mb-4">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="form-control"
                                maxlength="150"
                                value="<?= e($_POST['email'] ?? $admin['email']) ?>"
                                required
                            >

                        </div>

                        <button type="submit" class="btn btn-primary">

                            <i class="fas fa-save me-2"></i>
                            Save Changes

                        </button>

                    </form>

                    <hr class="my-4">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                        <div>

                            <h6 class="fw-bold mb-1">
                                Account Security
                            </h6>

                            <p class="text-muted small mb-0">
                                Change your administrator password.
                            </p>

                        </div>

                        <a
                            href="<?= e(url('change-password.php')) ?>"
                            class="btn btn-outline-primary"
                        >

                            <i class="fas fa-lock me-2"></i>
                            Change Password

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
