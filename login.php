
<?php
/**
 * =========================================================
 * MOODIFY - USER LOGIN
 * File: login.php
 * =========================================================
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';

// Redirect users who are already logged in.
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(url('admin/index.php'));
    }

    redirect(url('dashboard.php'));
}

$pageTitle = 'Login to Your Account';

$error = '';
$email = '';

// Process login form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCsrf()) {

        $error = 'Your session has expired. Please refresh the page and try again.';

    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {

            $error = 'Please enter both your email address and password.';

        } else {

            // IMPORTANT: Use loginUser(), not authenticateUser().
            $result = loginUser($email, $password);

            if (!empty($result['success'])) {

                setFlash(
                    'success',
                    'Welcome back! You have successfully logged in.'
                );

                // Record daily activity.
                recordDailyActivity((int) $_SESSION['user_id']);

                // Redirect according to account role.
                if (isAdmin()) {
                    redirect(url('admin/index.php'));
                }

                redirect(url('dashboard.php'));

            } else {

                $error = $result['message'] ?? 'Invalid email address or password.';
            }
        }
    }
}

// Load page header.
require_once __DIR__ . '/includes/header.php';
?>

<?php showFlash(); ?>

<section class="auth-section">
    <div class="container">

        <div class="row justify-content-center align-items-center">

            <div class="col-lg-5 col-md-7">

                <div class="auth-card">

                    <div class="auth-heading text-center">

                        <div class="auth-icon">
                            <i class="fas fa-user-circle"></i>
                        </div>

                        <h1>Welcome Back!</h1>

                        <p>
                            Sign in to continue your motivation journey.
                        </p>

                    </div>

                    <?php if ($error !== ''): ?>

                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= e($error) ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST"
                          action="<?= e(url('login.php')) ?>"
                          id="loginForm">

                        <?= csrfField() ?>

                        <div class="mb-3">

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
                                    placeholder="Enter your email address"
                                    value="<?= e($email) ?>"
                                    maxlength="150"
                                    autocomplete="email"
                                    required
                                    autofocus
                                >

                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>

                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="input-group-text"
                                    data-toggle-password="password"
                                    aria-label="Show or hide password"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>

                            </div>

                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">

                            <span class="small text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                Secure login
                            </span>

                            <a href="<?= e(url('forgot-password.php')) ?>"
                               class="small">
                                Forgot password?
                            </a>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary btn-lg w-100"
                            id="loginButton">

                            <i class="fas fa-sign-in-alt me-2"></i>
                            Sign In

                        </button>

                    </form>

                    <div class="auth-footer text-center mt-4">

                        <p>
                            Don't have an account?

                            <a href="<?= e(url('register.php')) ?>">
                                Create Account
                            </a>
                        </p>

                    </div>

                    <div class="text-center mt-3">

                        <a href="<?= e(url('index.php')) ?>"
                           class="back-home-link">

                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Homepage

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>
</section>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
